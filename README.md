<p align="center">
  <img src="docs/banner.svg" alt="Base & Build - Sistema de Inventario" width="100%">
</p>

<p align="center">
  <a href="https://base-build.wuaze.com"><img src="https://img.shields.io/badge/DEMO-base--build.wuaze.com-F07A35?style=for-the-badge&labelColor=151B22" alt="Demo"></a>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-151B22?style=flat-square&logo=php&logoColor=F07A35" alt="PHP">
  <img src="https://img.shields.io/badge/MySQL%20%2F%20MariaDB-151B22?style=flat-square&logo=mysql&logoColor=F07A35" alt="MySQL">
  <img src="https://img.shields.io/badge/XAMPP-151B22?style=flat-square&logo=xampp&logoColor=F07A35" alt="XAMPP">
  <img src="https://img.shields.io/badge/HTML5%20%2B%20CSS3-151B22?style=flat-square&logo=html5&logoColor=F07A35" alt="HTML y CSS">
  <img src="https://img.shields.io/badge/Proyecto%20Final-Ciclo%20IV%20·%202026-F07A35?style=flat-square&labelColor=151B22" alt="Ciclo IV">
</p>

---

## Sobre el proyecto

**Base & Build** es una aplicación web para el control de inventario de una ferretería de tamaño medio. Reemplaza las hojas de cálculo y los cuadernos físicos por un sistema centralizado que gestiona **productos, categorías, proveedores y movimientos de stock**, con **roles de acceso diferenciados** y **trazabilidad completa**: cada entrada o salida de mercancía queda registrada con el usuario que la realizó y su documento soporte.

### El problema que resuelve

| Antes | Con Base & Build |
|---|---|
| Stock real desconocido | Stock actualizado automáticamente con cada movimiento |
| Sin trazabilidad de quién hizo qué | Cada operación queda asociada a su usuario |
| Categorías y proveedores duplicados | Catálogos únicos con integridad referencial |
| Registros eliminados que rompen el historial | Bloqueo de borrado cuando existen dependencias |
| Todos con acceso a todo | Roles de **Administrador** y **Vendedor** |

---

## Funcionalidades

- **Autenticación segura**: contraseñas cifradas con `password_hash()`, cierre de sesión y cierre automático por inactividad.
- **Panel de control**: indicadores de total de productos, stock bajo, movimientos, valor del inventario, proveedores activos y salidas del día, adaptados al rol.
- **Productos**: SKU único, precio, stock actual y mínimo; búsqueda por nombre o SKU, filtro por categoría y alerta visual de stock bajo.
- **Categorías y proveedores**: CRUD completo con conteo de productos asociados; no se pueden eliminar si tienen productos vinculados.
- **Kardex de movimientos**: entradas y salidas dentro de una **transacción**; si una salida supera el stock disponible, se rechaza y no se modifica nada.
- **Ventas**: total vendido calculado a partir de las salidas de stock, con filtro por periodo.
- **Usuarios**: creación, edición, cambio de rol y desactivación de cuentas; siempre debe quedar al menos un administrador activo y nadie puede eliminarse a sí mismo.
- **Interfaz**: diseño responsivo, oscuro, con superficies translúcidas, barras adhesivas e iconos para cada acción.

### Roles

| Permiso | Administrador | Vendedor |
|---|:---:|:---:|
| Consultar productos y movimientos | ✔ | ✔ |
| Registrar salidas de stock | ✔ | ✔ |
| Registrar entradas de stock | ✔ | — |
| Gestionar categorías y proveedores | ✔ | — |
| Gestionar usuarios | ✔ | — |

---

## Capturas

<table>
  <tr>
    <td width="50%"><b>Productos</b><br><img src="docs/capturas/productos.png" alt="Módulo de productos"></td>
    <td width="50%"><b>Movimientos (kardex)</b><br><img src="docs/capturas/movimientos.png" alt="Módulo de movimientos"></td>
  </tr>
  <tr>
    <td><b>Ventas</b><br><img src="docs/capturas/ventas.png" alt="Módulo de ventas"></td>
    <td><b>Categorías</b><br><img src="docs/capturas/categorias.png" alt="Módulo de categorías"></td>
  </tr>
  <tr>
    <td><b>Proveedores</b><br><img src="docs/capturas/proveedores.png" alt="Módulo de proveedores"></td>
    <td><b>Usuarios</b><br><img src="docs/capturas/usuarios.png" alt="Módulo de usuarios"></td>
  </tr>
</table>

---

## Modelo de datos

Base de datos **`bd_ferreteria`** con seis tablas relacionadas mediante claves primarias, foráneas y únicas.

<p align="center">
  <img src="docs/diagrama-relacional.png" alt="Diagrama relacional" width="420">
</p>

| Tabla | Descripción |
|---|---|
| `usuarios` | Cuentas del sistema, rol, estado y último acceso |
| `categorias` | Líneas de negocio (Construcción, Gasfitería, Electricidad, etc.) |
| `proveedores` | RUC/DNI, razón social, teléfono y contacto |
| `productos` | Catálogo con SKU, precio y stock, ligado a categoría y proveedor |
| `tipos_movimiento` | Entrada o salida y su efecto sobre el stock |
| `movimientos_inventario` | Kardex: producto, tipo, usuario, cantidad, fecha y observación |

---

## Instalación local

1. Instala [XAMPP](https://www.apachefriends.org/) e inicia **Apache** y **MySQL**.
2. Clona el repositorio dentro de `htdocs`:
   ```bash
   cd C:/xampp/htdocs
   git clone <url-de-este-repositorio>
   ```
3. Abre **phpMyAdmin** (`http://localhost/phpmyadmin`), crea la base de datos `bd_ferreteria` e importa el script SQL incluido en el repositorio.
4. Revisa los datos de conexión (host, usuario y contraseña de MySQL) en el archivo de configuración del proyecto.
5. Abre el navegador en `http://localhost/<carpeta-del-proyecto>`.

> La dirección base se genera automáticamente, así que el sistema funciona tanto en una subcarpeta de `localhost` como en la raíz de un dominio.

---

## Alcance

**No incluye** facturación electrónica, integración con cajas o lectores de código de barras, exportación a PDF/Excel, control de lotes o vencimientos, ni recuperación de contraseña por correo. Estas mejoras quedan propuestas para versiones futuras.

---

## Equipo

<table>
  <tr>
    <td align="center"><b>Mancin Rafael Edoardo</b><br><sub>Desarrollador</sub></td>
    <td align="center"><b>Feliz Huerta Cristopher</b><br><sub>Desarrollador</sub></td>
  </tr>
</table>

**Docente:** Ing. Franco Sánchez Rodríguez
**Institución:** Instituto de Educación Superior Público - Chancay · 2026 - IV

---

<p align="center">
  <img src="docs/logo.svg" alt="Base & Build" width="40"><br>
  <sub>Base & Build · PHP + MySQL · Proyecto Final Ciclo IV</sub>
</p>
