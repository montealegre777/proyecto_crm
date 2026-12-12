# Credenciales de prueba del seed

Estas credenciales son exclusivamente para desarrollo local. Cámbialas antes de publicar el sistema.

| Rol | Usuario (correo) | Contraseña inicial |
|---|---|---|
| Administrador | `admin@crm.test` | `AdminCRM#2026` |
| Técnico | `tecnico@crm.test` | `TecnicoCRM#2026` |
| Cliente | `cliente@crm.test` | `ClienteCRM#2026` |

Las tres contraseñas se guardan como hashes Argon2id generados mediante `password_hash()` de PHP. El seed no almacena las contraseñas en texto plano.

El rol `Asistencia de Mantenimiento` no se incluye como usuario del seed hasta que se confirme si seguirá formando parte del producto. Se conserva la numeración histórica del rol Cliente (`id_rol = 4`).
