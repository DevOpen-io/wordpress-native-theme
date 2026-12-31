# Media, fonts, video

## §8. Media, fonts, video

### 8.1 Images: to the media library over REST [Tested]

`setup/media.py` uploads every file the design uses (`assets/photos|posters|logos|v/…`) with `POST /wp/v2/media`: the body is the file itself, with `Content-Type` and `Content-Disposition: attachment; filename="xx-<folder>-<name>.<ext>"` headers. The alt text is written with a second request (`alt_text`, `title`); it is the `alt` in the source HTML or, failing that, the client's media inventory.

The map is `setup/media.json`: `"assets/…/file" → {id, url, alt, md5}`.
- **Safe to run again:** skipped when the md5 is the same.
- **If the client sends new content under the same name** (different md5): the file is uploaded under a new name with a version suffix (`xx-photos-name-v2.webp`), the entry points at the new file, and the old one stays in the `previous` field and in the library. On rollback the previous theme package points at the old address. A file in the library is never overwritten.
- The hero film is not uploaded by this script; it is uploaded separately with our own encoding (§8.3).
- **If there is no live site yet** (no REST address), or there are only a few photos, images are kept in the theme: `{{XX_THEME}}/assets/…` **[Tested: Playground]**. The cost is described in §21.

### 8.2 Fonts: in the theme, local [Tested]

Google Fonts is not used (outside request, privacy, speed). If the design links it, `build.py --fetch-fonts` downloads the woff2 files into the theme and writes the same `@font-face` rules with local addresses; several weights of a variable font share one file, so keep all the rules **[Tested: Playground]**. The design's `@font-face` files (woff2 + licence, OFL for example) are copied into the theme: `<theme>/assets/fonts/<family>/`. The media library may not accept woff2, and the font is part of the theme. The address starts with `{{XX_THEME}}/assets/`. The text page and the 404 get the same files through `parts/fonts.css` (build.py writes the `@font-face` rules with relative addresses). For a commercial typeface ask for the web licence.

**First thing to check after an upload:** does a woff2 in the theme and `parts/fonts.css` return 200 on the live site. On a 403/404 the site falls back to the substitute font.

### 8.3 Hero film [Tested]

- **Two sources:** HEVC first, then H.264.
  ```html
  <video autoplay muted loop playsinline poster="…/poster.webp">
    <source src="…/film-hevc.mp4" type='video/mp4; codecs="hvc1"'/>
    <source src="…/film-h264.mp4" type='video/mp4; codecs="avc1.640028"'/>
  </video>
  ```
  The HEVC type is **deliberately the short `hvc1`**: with the full string (`hvc1.1.6.L120.B0`) Android Chrome said it could play it and then could not decode it on some devices, so the film did not play. Safari recognises the short `hvc1`; Chrome and Firefox return empty and move on to H.264. HEVC therefore only goes to Apple devices. HEVC playback in iPhone Safari was not tried separately **[Unverified]**.
- **Encoding:** with macOS VideoToolbox, no ffmpeg needed: `video/encode <in> <out> hevc|h264 1920 1080 <kbps>` (HEVC 1100, H.264 1600 kbps; a small tool that calls VideoToolbox, not shipped with this skill). A 26-second 11.7 MB film → HEVC 3.7 MB + H.264 5.3 MB; PSNR 33–40 dB. Frames are compared with `video/frame` (not shipped either).
- **The poster** is the film's first frame, webp. The image preload (`<link rel="preload" as="image">`) must be **the same file** as the poster. This went wrong twice: first our own poster change missed the preload, then the client's new package still preloaded the old poster (about 100 KB unused on every first visit). build.py matches the preload to the poster and checks that there is a single preload link.
- The old film and poster stay in the library; to go back, change the key in `media-video.json`.

### 8.4 Off-screen videos and images

For videos see §11.2 **[Tested]**. On phones (Safari) the first frame of the scrolling sections started black; the likely cause is lazy loading starting late. Fix: two screens before the section, images become `eager` and the first video starts loading (`extra.js`). The problem could not be reproduced in Chrome, and the fix was not confirmed separately on a real iPhone **[Unverified]**.
