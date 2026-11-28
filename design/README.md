# Brand assets

- `deaddrops.icon`: the app icon, made with Icon Composer (Xcode). Its layer `Assets/pictogramme.svg` is the
  pictogram used everywhere on the website, without background (`assets/icons/deaddrops.svg`, favicon, logo files in
  `assets/images/brand/`).

## Regenerate the PNG icons

```bash
# 1. Render the icon with Icon Composer (macOS)
"/Applications/Icon Composer.app/Contents/Executables/ictool" design/deaddrops.icon \
  --export-image --output-file var/tmp/ios-1024.png --platform iOS --rendition Default --width 1024 --height 1024 --scale 1

# 2. apple-touch-icon, Android / PWA icons (public/)
docker compose exec php php design/make-app-icons.php var/tmp/ios-1024.png

# 3. Pictogram for the emails (public/icons/email-logo.png)
docker compose exec php php design/make-email-logo.php
```
