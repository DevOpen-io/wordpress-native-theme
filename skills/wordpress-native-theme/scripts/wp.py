"""REST helper. Credentials in ~/.wp-<project> (user:application-password), address in ~/.wp-<project>-url. Project name from the WP_PROJECT environment variable.

Credentials only ever go to the site's own host, and only over HTTPS (localhost is exempt for local tests).
Any other address, or a redirect to another host, is stopped before the request is sent.
WP_PROJECT=preview is the local site: preview.py writes its two files into .preview, beside this script."""
import base64, http.cookiejar, json, os, time, urllib.request, urllib.error
from urllib.parse import urlsplit
PROJECT = os.environ.get("WP_PROJECT", "project")
HOME = os.path.join(os.path.dirname(os.path.abspath(__file__)), ".preview") if PROJECT == "preview" else os.path.expanduser("~")
SITE = open(os.path.join(HOME, f".wp-{PROJECT}-url")).read().strip().rstrip("/")
AUTH = "Basic " + base64.b64encode(open(os.path.join(HOME, f".wp-{PROJECT}")).read().strip().encode()).decode()


def safe(url):
    u, s = urlsplit(url), urlsplit(SITE)
    if (u.hostname, u.port) != (s.hostname, s.port):
        raise ValueError(f"Credentials only go to {s.netloc}; asked for: {u.netloc}")
    if u.scheme != "https" and u.hostname not in ("localhost", "127.0.0.1"):
        raise ValueError("Credentials are not sent without HTTPS: " + url)
    return url


class Redirects(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return super().redirect_request(req, fp, code, msg, headers, safe(newurl))


OPENER = urllib.request.build_opener(Redirects, urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))


def request(path, data=None, method=None, raw=None, headers=None, tries=3, timeout=240):
    url = safe(path if path.startswith("http") else SITE + "/wp-json" + path)
    for i in range(tries):
        body = raw if raw is not None else (json.dumps(data).encode() if data is not None else None)
        req = urllib.request.Request(url, data=body, method=method or ("POST" if body is not None else "GET"))
        req.add_header("Authorization", AUTH)
        if raw is None and data is not None:
            req.add_header("Content-Type", "application/json")
        for k, v in (headers or {}).items():
            req.add_header(k, v)
        try:
            with OPENER.open(req, timeout=timeout) as r:
                t = r.read().decode()
                return json.loads(t) if t else None
        except urllib.error.HTTPError as e:
            t = e.read().decode()
            if e.code == 401:
                return {"_error": 401, "body": t[:300]}
            if e.code >= 500 and i < tries - 1:
                time.sleep(3)
                continue
            try:
                return {"_error": e.code, **json.loads(t)}
            except Exception:
                return {"_error": e.code, "body": t[:1500]}
        except (urllib.error.URLError, TimeoutError):
            if i < tries - 1:
                time.sleep(4)
                continue
            raise


GET = lambda p: request(p)
POST = lambda p, v: request(p, v)
