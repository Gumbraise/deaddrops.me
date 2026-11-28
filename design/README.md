# Brand assets

- `deaddrops.icon`: the app icon, made with Icon Composer (Xcode). Its layer `Assets/pictogramme.svg` is the
  pictogram used everywhere on the website, without background (`assets/icons/deaddrops.svg`, favicon, logo files in
  `assets/images/brand/`).

## The logo

`assets/icons/deaddrops-logo.svg` (used in the pages, in the text color), `assets/icons/deaddrops-mark.svg` (pictogram
alone) and `assets/images/brand/deaddrops-logo-*.svg` are pure vector images: the "deaddrops.me" wordmark is outlined
from JetBrains Mono Bold (OFL), so no font is needed to display them. To rebuild them (needs `fontTools`):

```bash
docker compose cp php:/usr/share/fonts/truetype/jetbrains-mono/JetBrainsMono-Bold.ttf var/tmp/
python3 design/scripts/build-logo.py var/tmp/JetBrainsMono-Bold.ttf
```

## Regenerate the PNG icons

```bash
# 1. Render the icon with Icon Composer (macOS)
"/Applications/Icon Composer.app/Contents/Executables/ictool" design/deaddrops.icon \
  --export-image --output-file var/tmp/ios-1024.png --platform iOS --rendition Default --width 1024 --height 1024 --scale 1

# 2. apple-touch-icon, Android / PWA icons (public/)
docker compose exec php php design/make-app-icons.php var/tmp/ios-1024.png

# 3. Full logo for the emails (public/icons/email-logo.png)
docker compose exec php php design/make-email-logo.php
```
