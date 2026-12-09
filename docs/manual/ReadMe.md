# EN: aktuelle Version in den Arbeitsordner kopieren (xxx ersetzen; oder IDE Save As)
cp ./docs/manual/en/BwPostman_manual_en_xxx.odt ./docs/manual/en/zip/BwPostman_manual.odt

# EN: content.xml extrahieren
unzip -p ./docs/manual/en/zip/BwPostman_manual.odt content.xml > ./docs/manual/en/zip/content.xml

# EN: Vibe-Datei als ./docs/manual/en/zip/content.xml ablegen, dann Backup
cp ./docs/manual/en/zip/BwPostman_manual.odt ./docs/manual/en/zip/BwPostman_manual.odt.bak

# EN: Zurückpacken, NUR mit -j vom Root
zip -j ./docs/manual/en/zip/BwPostman_manual.odt ./docs/manual/en/zip/content.xml

# EN: Kontrolle: mimetype muss erster Eintrag sein, genau EIN content.xml ohne Ordnerpräfix
unzip -l ./docs/manual/en/zip/BwPostman_manual.odt




# DE: aktuelle Version in den Arbeitsordner kopieren (xxx ersetzen; oder IDE Save As)
cp ./docs/manual/de/Handbuch_BwPostman_xxx.odt ./docs/manual/de/zip/Handbuch_BwPostman.odt

# DE: content.xml extrahieren
unzip -p ./docs/manual/de/zip/Handbuch_BwPostman.odt content.xml > ./docs/manual/de/zip/content.xml

# DE: Vibe-Datei als ./docs/manual/de/zip/content.xml ablegen, dann Backup
cp ./docs/manual/de/zip/Handbuch_BwPostman.odt ./docs/manual/de/zip/Handbuch_BwPostman.odt.bak

# DE: Zurückpacken, NUR mit -j vom Root
zip -j ./docs/manual/de/zip/Handbuch_BwPostman.odt ./docs/manual/de/zip/content.xml

# DE: Kontrolle: mimetype muss erster Eintrag sein, genau EIN content.xml ohne Ordnerpräfix
unzip -l ./docs/manual/de/zip/Handbuch_BwPostman.odt
