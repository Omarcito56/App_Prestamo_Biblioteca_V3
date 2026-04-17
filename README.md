Cambiar las siguientes rutas de manera manual del archivo **admin/panel-control** para que el _fetch_ funcione correctamente.

# Línea 259

`fetch('http://localhost/admin/obtener_reservas.php')`

# Línea 384

`fetch('http://localhost/admin/obtenerNumReservas.php')`

# Línea 395

`fetch('http://localhost/admin/obtenerNumUsuarios.php')`

# Línea 404

`fetch('http://localhost/admin/autorizar_prestamo.php')`

---

También es necesario cambiar la ruta del siguiente archivo ubicado en **public/js/index.js** por la ruta del servidor

# Línea 21

`fetch("http://localhost/libros.php")`

---

Al igual que cambiar las siguientes rutas por las del servidor de las siguientes variables de entorno, ubicadas en el archivo **.env**

`LOGOUT_IMG_URL=https://ceit.space/public/img/logouttn.png`
`LOGOCEIT_IMG_URL=https://ceit.space/admin/logoceit.jpg`

---

Estas rutas deben ser cambiadas por las rutas del **servidor** ejemplo:

**https://ceit.space**/admin/obtener_reservas.php
**https://ceit.space**/admin/obtenerNumReservas.php
**https://ceit.space**/admin/obtenerNumUsuarios.php
**https://ceit.space**/admin/autorizar_prestamo.php
**http://ceit.space**/libros.php
**https://ceit.space**/public/img/logouttn.png
**https://ceit.space**/admin/logoceit.jpg

---

# Tareas Cron

El proyecto requiere que se habiliten algunas tareas o trabajos cron con la siguiente configuración en ciertos archivos

+-------+------+-----+-------+------------+
| Minuto| Hora | Día | Mes   | Día Semana |
+-------+------+-----+-------+------------+
|   0   |  0   |  *  |   *   |    *       |
+-------+------+-----+-------+------------+

wget -q -0 - "https://ceit.space/admin/send_reminders.php" >/dev/null 2>&1

wget -q -0 - "https://ceit.space/admin/eliminar_reservaciones_antiguas.php" >/dev/null 2>81

wget -q -0 - "https://ceit.space/admin/send_reminders_presencial.php" >/dev/null 2>81

Nota: https://ceit.space debe ser **reemplazado**