Translations completed using AI may not be accurate. Please create a pull request to correct mistakes or contact us at digitalhumanities@csuohio.edu.

## Regenerating translation files

Regenerate the template with **both** keywords:

```bash
xgettext --language=PHP --from-code=utf-8 --keyword=__ --keyword=plural:1,2 \
    --no-wrap --no-location --output=languages/CuratescapeTagEnhancements.pot $(find . -name "*.php" -not -path "./.git/*" | sort)
```

Then update each catalog and recompile:

```bash
cd languages
for lang in de_DE es_ES fr_FR; do
    msgmerge --backup=off --no-wrap --update $lang.po CuratescapeTagEnhancements.pot
    msgfmt --check --statistics -o $lang.mo $lang.po
done
cp es_ES.mo es.mo
cp fr_FR.mo fr.mo
```

Omeka loads `<locale>.mo` for the site's configured locale, and core's Spanish and French locales are `es` and `fr`. The `es.mo` and `fr.mo` copies cover sites using those; there are no separate `es.po` or `fr.po` files.

### Plural strings must remain `msgid_plural` entries

`Related Tag`/`Related Tags` is used via `plural()` and must stay a gettext plural entry (`msgid` + `msgid_plural` + `msgstr[0]`/`msgstr[1]`), never a plain entry. See the Curatescape plugin's languages README for why.

The `Plural-Forms` header differs per language: `(n != 1)` for de_DE/es_ES, `(n > 1)` for fr_FR.
