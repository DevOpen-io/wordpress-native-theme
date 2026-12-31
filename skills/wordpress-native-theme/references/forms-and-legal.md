# Forms, legal pages, 404

## §9. Forms: theme REST endpoint + Forminator storage [Tested]

The design's form keeps its look and its own validation. When validation passes, `extra.js` posts the fields as JSON to `{{XX_REST}}`: `fetch(url, {method: 'POST', headers: {'Content-Type': 'application/json'}, body, credentials: 'omit', keepalive: true})`. On an error the form comes back and the design's message area says "Could not be sent, please try again."

**Hooking into the design's script [Tested: Playground]:** transform.py replaces one line in it, the one that runs when validation has passed (a fake success message, or the preview's "nothing is sent"), with a call such as `abSend(form, message)`; `assert` that the line is found exactly once. The function is in `extra.js`:

```js
const abText = k => document.querySelector('[data-msg="' + k + '"]').textContent;
async function abSend(form, message) {
  const f = form.elements, button = form.querySelector('[type=submit], button');
  const data = { form: 'contact', lang: document.documentElement.lang, name: f.name.value, email: f.email.value, consent: f.consent.checked ? 1 : 0 };
  const request = { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data), credentials: 'omit', keepalive: true };
  button.disabled = true; message.textContent = '';
  try {
    const r = await fetch('{{XX_REST}}', request);
    if (!r.ok) throw r;
    message.textContent = abText('ok'); form.reset();
  } catch { message.textContent = abText('fail'); }
  button.disabled = false;
}
```

- **The keys** must be the ones `form.php` knows: `form` (a key of `XX_FORMS`), the fields of that form, `lang` and `consent` (1). All values are strings except `consent`. On a two-language site a request without `lang` is a 400. Read a control through `form.elements`: `form.name` is the form's own name.
- **Messages the script shows** are strings in JavaScript, so they are neither translated nor editable. Put them in the page as `<span hidden data-msg="ok">…</span>` (and `fail`, `fill`) and let the script read them from there; `fields.py` then makes a field of each. If the design has no text for a case or a language, write one and put it on the list for the client's approval; do not leave it out.

**The fields** are one list at the top of `form.php`; the check, the entry in Forminator and the email are made from it:

```php
const XX_FORMS = array(
	'contact' => array(
		'label'  => 'Contact',
		'fields' => array(
			'name'  => array( 'label' => 'Name', 'type' => 'name', 'max' => 100, 'required' => true ),
			'topic' => array( 'label' => 'Topic', 'type' => 'text', 'options' => array( 'Option A', 'Option B' ) ),
		),
	),
);
```

Types: `name`, `email`, `phone`, `textarea`, `text`. With `options` only those values pass. A field without `required` may stay empty. The theme written in templates (§23) already has a form that uses this list (`contact-form.php`); each field needs its label in the content file.

The endpoint (`xx_submit`, `form.php`):
1. **Known fields only**, with length limits. A field with choices is compared with its list of options. Email with `is_email`, phone `[0-9+()\s.-]`, consent = 1. Anything else is a **400**.
2. **Limit:** 5 submissions per IP in 10 minutes, 60 per hour on the site → **429**. The counter is a `transient`, the IP only a salted md5; it is not stored. `xx_rate_limit` also keeps the moment the window ends: a counter that restarts its time with every submission would eventually answer 429 to valid submissions that arrive rarely but steadily.
3. **Storage:** `Forminator_API::add_form_entry` if Forminator is there. The forms create themselves on the first submission (`xx_forminator_form`, ids in the `xx_forminator_forms` option) and stay **drafts**. If one is published, Forminator's own open endpoint accepts entries for it as well; it must stay a draft.
4. **Notification:** an entry through the API does not trigger Forminator's email; the theme sends it with `wp_mail`, with the site name in the subject and `Reply-To` the sender. The recipient is the site administrator's address (Settings → General) unless the `xx_submission_email` filter gives another one; ask the client which address it should be. **Only if it can send:** `function_exists('mail') || has_action('phpmailer_init')`. If PHP `mail()` is disabled on the host and there is no SMTP plugin, `wp_mail` causes a fatal error in PHPMailer and the endpoint cannot even return a 500 **[Tested: mail() was disabled on two different hosts]**. After saving, the `xx_submission_saved` action runs; later notifications (SMTP, Workspace, CRM) hook into it without touching the theme.
5. **200** if either the entry or the email worked, **500** if neither did. So one of the two is a setup requirement: if Forminator is not active and the server cannot send email, a valid submission also gets a 500. The endpoint always returns JSON: most designs read `response.json()` without looking at `ok`.

Why there is no nonce: the pages come from the LiteSpeed cache; the nonce in the cache goes stale and valid submissions are rejected (this happened in another project). The endpoint uses no cookies and needs no session; the protection is the field validation and the limit.

Watch out for:
- **Email delivery:** if the domain's email is on Microsoft 365 and SPF is `-all`, mail from the server's PHP `mail()` will most likely be rejected **[Unverified]**. The real record is in Forminator (Forminator → Forms → ⚙ → View submissions). SMTP is a separate decision (WP Mail SMTP / FluentSMTP).
- **Retention** (Forminator → Settings → Data) is the client's decision and must agree with the privacy text.
- **Behind a proxy** (Cloudflare) `REMOTE_ADDR` is the proxy's IP and the limit counts everyone as one person. Do not turn the proxy on before the real-IP header is set (§15.4).
- **A test submission** creates a real entry and a real email: make one only after the user has approved it. In tests the endpoint is always intercepted (§13).
- **Sending to an outside CRM** needs its endpoint address, authentication and field names; the key lives in a `wp-config.php` constant, not in the theme **[Unverified]**.

## §10. Legal pages and 404 [Tested]

- **The texts** are in `pages/<slug>.<lang>.html`. `pages/upload.py [draft|publish]` creates or updates them over REST; it finds them by slug and makes no copies. For Turkish `?lang=tr` (§6.2).
- **Order:** pages are created as **drafts** first. If they are published while the theme does not yet know the `text` type (an old version that prints the home page everywhere), the privacy address shows the home page. After the theme is uploaded, `publish`.
- `text-page.php` prints the page content in the site's typeface and colours: the design's logo, title, `the_content()`, and a small footer with the site name and the privacy page chosen in Settings → Privacy. Set the colours and the typeface in its `<style>` from the design. These pages can be edited in the admin.
- **The 404** is in the site's language: large heading, short explanation, a button to the home page (in the design's button style). If needed, the design's accent typeface (such as `parts/accent.css`) is printed inline on the 404 only. The status code must really be 404; `health.py` checks it in both languages.
- **The privacy sentence** and link in the forms; privacy and cookie links in the footer.
- Do not change legal text. If the old text contradicts the site (address, retention, services no longer offered), give the client a list. A Turkish translation has to be seen by a lawyer.
