# Aggiornamenti e release

L'updater legge `https://api.github.com/repos/frattomella/lusi-permute/releases`, ignora draft e prerelease e usa soltanto release pubblicate. Cerca prima `lusi-permute.zip`, quindi usa lo ZIP del tag come fallback.

## Creare una release

1. Sincronizzare la versione in `lusi-permute.php`, `readme.txt` e `CHANGELOG.md`.
2. Eseguire lint e test su WordPress.
3. Committare e pubblicare il branch principale.
4. Creare e pubblicare il tag `vMAJOR.MINOR.PATCH`.
5. Attendere il workflow **Build and publish release**.
6. Verificare che la release sia pubblica, non prerelease e contenga `lusi-permute.zip`.
7. Aprire **Lusi Permute → Stato sistema → Controlla aggiornamenti** su un'installazione con la versione precedente.

Il workflow interrompe la release se il tag non coincide con `LUSI_PERMUTE_VERSION` o se il lint fallisce. Lo ZIP contiene direttamente la directory `lusi-permute/`.

Il token GitHub è opzionale. Per repository pubblico serve soltanto ad aumentare il limite API; non viene esportato né incluso nello ZIP.

