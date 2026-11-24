# QZ Tray certificate setup

The application reads the public certificate from `webroot/files/qztray/digital-certificate.txt` (or `QZ_CERTIFICATE_PATH`) and the private key from `config/qztray/private-key.pem` (or `QZ_PRIVATE_KEY_PATH`). The private key must remain outside `webroot` and must not be committed.

For production, obtain a QZ Tray-signed certificate and private key from QZ Industries, install the public certificate in the webroot file above, and store the private key on the server with permissions readable by PHP only. For development, a locally generated certificate can be used after importing/trusting it in QZ Tray on each kiosk computer.

Example environment overrides:

```
QZ_CERTIFICATE_PATH=C:\path\to\digital-certificate.txt
QZ_PRIVATE_KEY_PATH=C:\path\to\private.key
```
