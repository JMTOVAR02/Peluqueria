# Peluquería App

Aplicación web para la gestión de una peluquería, desarrollada como proyecto final de Desarrollo de Aplicaciones Web.  
El sistema permite administrar clientes, empleados, servicios, horarios y citas, diferenciando entre usuarios administradores y usuarios clientes.

---

## Descripción del proyecto

Peluquería App es una aplicación web orientada a facilitar la organización interna de una peluquería.  
Su objetivo principal es centralizar la gestión de citas y de los recursos del negocio en una única plataforma.

La aplicación permite:

- registrar y gestionar clientes
- registrar y gestionar empleados
- crear y administrar servicios
- asignar horarios a los empleados
- crear, editar y consultar citas
- visualizar la agenda diaria
- gestionar usuarios con distintos roles
- permitir que el cliente consulte y gestione sus propias citas
- permitir que el cliente edite su perfil y contraseña

---

## Tecnologías utilizadas

- **PHP**
- **MySQL**
- **HTML5**
- **CSS3**
- **JavaScript**
- **Bootstrap 5**
- **XAMPP**
- **phpMyAdmin**

---

## Estructura del proyecto

```text
peluqueria-app/
│
├── assets/
│   ├── css/
│   ├── img/
│   └── js/
│
├── config/
│   └── database.example.php
│
├── controllers/
│
├── database/
│   └── peluqueria.sql
│
├── includes/
│
├── models/
│
├── views/
│
├── index.php
├── login.php
├── logout.php
└── README.md
```

---

## Funcionalidades principales

### Administrador

El usuario administrador puede:

- acceder al panel principal
- gestionar clientes
- gestionar empleados
- gestionar servicios
- gestionar horarios
- consultar la agenda diaria
- crear, editar y eliminar citas futuras
- gestionar usuarios
- cambiar datos y contraseñas de los usuarios
- visualizar el resumen diario de citas

### Cliente

El usuario cliente puede:

- iniciar sesión en el sistema
- consultar sus citas
- reservar nuevas citas
- editar citas futuras
- editar su perfil
- cambiar su contraseña

---

## Requisitos previos

Antes de ejecutar el proyecto, es necesario tener instalado:

- XAMPP
- PHP 8 o superior
- MySQL o MariaDB
- Navegador web moderno

---

## Instalación

### 1. Copiar el proyecto

Coloca la carpeta del proyecto dentro del directorio de XAMPP:

```text
htdocs/peluqueria-app
```

### 2. Iniciar servicios

Abre XAMPP y activa los servicios:

- **Apache**
- **MySQL**

### 3. Crear la base de datos

Abre phpMyAdmin en el navegador:

```text
http://localhost/phpmyadmin
```

Crea una base de datos llamada:

```text
peluqueria_db
```

Después importa el archivo:

```text
database/peluqueria.sql
```

### 4. Configurar la conexión

Utiliza el archivo de ejemplo:

```text
config/database.example.php
```

y crea un archivo local llamado:

```text
config/database.php
```

con los datos de tu entorno local.

Ejemplo habitual en XAMPP:

```php
<?php
$host = "localhost";
$dbname = "peluqueria_db";
$username = "root";
$password = "";
?>
```

### 5. Ejecutar el proyecto

Abre el navegador y entra en:

```text
http://localhost/peluqueria-app
```

---

## Acceso de prueba

Para probar la aplicación se puede utilizar el siguiente usuario administrador:

Correo: admin@peluqueria.com
Contraseña: 123456

--Usuario cliente
correo: marga@gmail.com
contraseña: 123456

---

## Módulos del sistema

### 1. Login
Permite el acceso al sistema según el rol del usuario.

### 2. Dashboard
Muestra el panel principal con accesos rápidos y estadísticas básicas.

### 3. Clientes
Permite registrar, editar, consultar y gestionar clientes.

### 4. Empleados
Permite administrar empleados activos del sistema.

### 5. Servicios
Permite crear y gestionar los servicios ofrecidos por la peluquería.

### 6. Horarios
Permite asignar horarios de trabajo a cada empleado.

### 7. Agenda diaria
Muestra la planificación del día por profesional, incluyendo citas y huecos disponibles.

### 8. Citas
Permite crear, editar, consultar y eliminar citas futuras.

### 9. Usuarios
Permite crear cuentas, editar datos, cambiar contraseñas y eliminar usuarios.

### 10. Mi perfil
Permite al cliente modificar su información personal y actualizar su contraseña.

---

## Reglas de funcionamiento destacadas

- Las citas se gestionan en intervalos de **15 minutos**.
- Los clientes solo pueden ver y modificar sus propias citas.
- Las citas pasadas no pueden editarse.
- Las citas pasadas tampoco pueden eliminarse.
- Los huecos horarios pasados no aparecen disponibles para reserva.
- La agenda diaria organiza la información por empleado.
- El sistema distingue entre rol **admin** y rol **cliente**.

---

## Diseño responsive

La aplicación ha sido adaptada para:

- escritorio
- tablet
- móvil

Se ha trabajado especialmente en la adaptación de:

- dashboard
- agenda
- clientes
- empleados
- servicios
- horarios
- citas
- historial del cliente
- usuarios
- formularios de creación y edición

---

## Posibles mejoras futuras

Como posibles líneas de mejora del proyecto, se plantean las siguientes:

- envío de recordatorios automáticos por correo
- integración de notificaciones
- calendario visual avanzado
- gestión de pagos
- subida de imágenes o fichas de clientes
- panel de estadísticas más completo
- recuperación de contraseña
- filtrado avanzado en agenda y citas

---

## Autoría

Proyecto desarrollado como trabajo final del ciclo de Desarrollo de Aplicaciones Web.

---

## Observaciones

Este proyecto ha sido desarrollado con fines académicos y de aprendizaje, simulando un entorno real de gestión para una peluquería.
