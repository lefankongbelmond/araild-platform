#!/usr/bin/env python3
"""Construit le ZIP cumulatif de livraison à partir de production/ (= htdocs/mconnect).

Usage : python3 devtools/livraison/construire-zip.py livraisons/mxconnect-maj-AAAAMMJJ.zip

Exclus (jamais livrés) : vendor/, storage/, tests/, phpunit.xml, composer.json/.lock,
bootstrap/cache/, tout fichier .env*, .secrets*, .gitignore, .DS_Store.
Le ZIP s'extrait dans htdocs/mconnect en remplaçant tout.
"""
import os, sys, zipfile

ROOT = 'production'
EXCLUDED_DIRS = {'mxconnect/vendor', 'mxconnect/storage', 'mxconnect/tests', 'mxconnect/bootstrap/cache', 'mxconnect/node_modules'}
EXCLUDED_FILES = {'mxconnect/phpunit.xml', 'mxconnect/composer.json', 'mxconnect/composer.lock'}

def excluded(rel: str) -> bool:
    name = os.path.basename(rel)
    if name.startswith('.env') or name.startswith('.secrets') or name in ('.gitignore', '.DS_Store'):
        return True
    if rel in EXCLUDED_FILES:
        return True
    return any(rel == d or rel.startswith(d + '/') for d in EXCLUDED_DIRS)

def main(out: str) -> None:
    n = 0
    with zipfile.ZipFile(out, 'w', zipfile.ZIP_DEFLATED) as z:
        for base, dirs, files in os.walk(ROOT):
            rel_base = os.path.relpath(base, ROOT).replace(os.sep, '/')
            rel_base = '' if rel_base == '.' else rel_base
            dirs[:] = sorted(d for d in dirs if not excluded(f'{rel_base}/{d}'.lstrip('/')))
            for f in sorted(files):
                rel = f'{rel_base}/{f}'.lstrip('/')
                if excluded(rel):
                    continue
                z.write(os.path.join(base, f), rel)
                n += 1
    print(f'{out} : {n} fichiers')

if __name__ == '__main__':
    main(sys.argv[1])
