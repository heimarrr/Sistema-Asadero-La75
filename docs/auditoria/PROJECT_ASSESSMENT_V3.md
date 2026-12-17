# PROJECT_ASSESSMENT_V3 — Auditoría técnica del Sistema Asadero La 75

> **Estado:** diagnóstico y plan de mejora; no autoriza cambios de código.
> **Fecha de revisión:** 16 de diciembre de 2026 (hora Colombia).
> **Repositorios revisados:**
> - Backend: [heimarrr/Sistema-Asadero-La75](https://github.com/heimarrr/Sistema-Asadero-La75)
> - Frontend: [heimarrr/Sistema-Asadero-La75-Front](https://github.com/heimarrr/Sistema-Asadero-La75-Front)
> **Base de revisión:** backend `main` en `69a2d578968fdfab4a0eff4550b85c3d03068e41`; frontend `main` en `80fd5aac494fe167468c5b54a293603a5fc26418`.

---

## 1. Resumen ejecutivo

El proyecto tiene una base técnica funcional y una separación razonable entre API Laravel y cliente React. Se observan avances recientes importantes: migración baseline y seeder, 119 pruebas backend reportadas por el último commit, un endpoint de dashboard para evitar varias peticiones independientes y una suite Playwright que el commit frontend declara haber ejecutado localmente con 4/4 casos.

Sin embargo, la revisión de los archivos actuales y de GitHub Actions identifica riesgos que conviene resolver antes de considerar el sistema listo para producción. Los más importantes son:

1. **Integridad referencial incompleta en la migración baseline:** las columnas que representan relaciones no declaran claves foráneas en la migración principal.
2. **Anulaciones de compras y ventas con concurrencia insuficientemente protegida:** los productos se leen y modifican sin bloquear las filas dentro de la transacción.
3. **Compra con datos económicos controlados por el cliente:** la API almacena el total y los precios recibidos; la validación de coincidencia no sustituye el cálculo autoritativo del servidor.
4. **Seeder con credenciales conocidas:** el seeder predeterminado crea cuentas de demostración con contraseñas fijas.
5. **CI frontend continúa en rojo:** en la última ejecución consultada, lint y build pasan, pero Playwright falla.
6. **Consultas sin paginación y dashboard con datos sin límite:** pueden degradar el rendimiento al crecer el histórico.
7. **Ramas principales sin protección:** tanto `main` del backend como `main` del frontend aparecen sin protección ni checks obligatorios.

**Evaluación global orientativa: 7.5/10.** Es una valoración de ingeniería basada en la inspección estática y los resultados visibles de CI, no una certificación de seguridad ni una prueba de carga. La prioridad inmediata no es cambiar de stack ni introducir microservicios: es reforzar reglas de negocio, integridad, concurrencia y CI.

## 2. Alcance, evidencia y límites

### Evidencia observada

- Backend: el último commit revisado incorpora la migración `2026_06_17_000001_create_asadero_business_tables.php`, el seeder `AsaderoSeeder` y actualiza el SQL usado por CI.
- Backend: GitHub Actions para el commit `69a2d578` finalizó en **success**. El commit reporta 119 pruebas y 4/4 E2E; la ejecución backend confirma el resultado de su workflow.
- Frontend: el último commit `80fd5aac` cambia el Home para consumir `GET /api/dashboard`; el mensaje del commit reporta lint, build y 4/4 E2E local.
- Frontend: la ejecución de GitHub Actions asociada al mismo SHA finalizó en **failure**. Los pasos Install dependencies, Lint, Build e Install Playwright Browsers pasan; **Run Playwright tests falla**.
- Los dos branches `main` consultados aparecen con `protected: false`.

### Límites

- No se ejecutó el proyecto en un entorno local ni se hizo una prueba de penetración, prueba de carga o revisión manual de toda la interfaz.
- No se deben considerar confirmadas las causas de los fallos Playwright hasta revisar el reporte y los artefactos de la ejecución.
- Los datos de dominio del asadero son datos de ejemplo del proyecto; las reglas de negocio deben validarse con el responsable del negocio antes de convertirlas en restricciones definitivas.
- Los hallazgos deben volver a verificarse contra el HEAD de cada repositorio antes de implementar, porque ambos repositorios pueden avanzar de forma independiente.

## 3. Estado de calidad actual

| Área | Evaluación | Comentario |
|---|---:|---|
| Arquitectura general | 8/10 | Backend API y frontend separados; suficiente para el alcance actual. |
| Backend y organización | 8/10 | Requests, controladores y modelos; falta extraer lógica transaccional repetida. |
| Reglas de negocio e inventario | 6.5/10 | Registro de venta tiene buenas bases; anulaciones y compras necesitan robustecerse. |
| Base de datos | 6/10 | Baseline versionado, pero faltan FKs en la migración y una estrategia segura de rollback. |
| Seguridad | 6.5/10 | Hay autenticación y middleware de roles; revisar credenciales demo, almacenamiento de token y controles de producción. |
| Frontend | 7.5/10 | Build y lint pasan; conviene modularizar y corregir CI E2E. |
| Pruebas y CI | 7/10 | Backend CI verde; frontend E2E rojo en la última ejecución consultada. |
| Rendimiento | 6.5/10 | Hay consultas completas y dashboard que aún carga conjuntos sin paginar. |
| Documentación y operación | 7/10 | Mejoró el setup reproducible; falta cerrar procedimientos de despliegue, respaldo y recuperación. |

Las puntuaciones son orientativas y no deben convertirse en objetivos aislados. El criterio de salida debe ser cumplir los criterios de aceptación de esta auditoría.

---

## 4. Hallazgos priorizados

### [P0] No se identificó un P0 confirmado

No se observó evidencia suficiente para declarar un fallo crítico explotable inmediato. Esto no equivale a afirmar que no existan vulnerabilidades.

### [P1] DB-01 — La migración baseline no declara claves foráneas

**Evidencia:** `database/migrations/2026_06_17_000001_create_asadero_business_tables.php`.

La migración crea columnas relacionales como:

- `usuarios.id_rol`
- `productos.id_categoria`
- `compras.id_proveedor` y `compras.id_usuario`
- `detalle_compras.id_compra` y `detalle_compras.id_producto`
- `ventas.id_usuario`
- `detalle_ventas.id_venta` y `detalle_ventas.id_producto`

Pero no declara `foreignId/foreign` ni `foreign()` para esas relaciones. El dump SQL usado en CI sí contiene relaciones, por lo que existe riesgo de divergencia entre el esquema generado por migraciones y el esquema usado por CI.

**Impacto:** una instalación nueva construida con migraciones puede aceptar registros huérfanos que el esquema del dump de CI rechazaría. Las pruebas podrían no representar exactamente una instalación real.

**Recomendación:**
1. Definir claves foráneas explícitas y tipos compatibles.
2. Definir índices y reglas `ON DELETE` deliberadamente. Para registros históricos de compras/ventas, preferir impedir el borrado físico de entidades relacionadas y usar estados/inactivación.
3. Añadir una prueba de integración que cree la base desde cero usando únicamente migraciones y verifique las relaciones.
4. Generar/validar el esquema de CI desde la misma fuente de verdad; evitar mantener dos esquemas divergentes.

**Criterios de aceptación:**
- `migrate:fresh --seed` funciona en una base vacía de pruebas.
- Las relaciones inválidas son rechazadas por la base de datos.
- Una prueba automatizada comprueba cada relación principal.
- El esquema de CI y el generado por migraciones coinciden en tablas, columnas, índices y restricciones.

### [P1] INV-01 — Anulación de venta sin bloqueo de filas de inventario

**Evidencia:** `app/Http/Controllers/Api/VentaApiController.php`, método `destroy()`.

El método carga la venta y sus detalles antes de iniciar la transacción. Después obtiene cada producto con `Producto::find()` y ejecuta `increment()` sin haber bloqueado previamente la fila del producto con `lockForUpdate()`.

**Impacto:** dos operaciones simultáneas (por ejemplo, anular y vender) pueden leer estados diferentes y producir movimientos de stock inconsistentes o una doble aplicación de una anulación bajo carreras.

**Recomendación:**
- Iniciar la transacción antes de leer el documento que se va a anular.
- Bloquear primero la venta y comprobar su estado dentro de la transacción.
- Bloquear los productos afectados en orden determinista por ID.
- Actualizar stock y estado de la venta/detalles en la misma transacción.
- Hacer la operación idempotente: una segunda anulación debe rechazarse sin volver a modificar existencias.

**Criterios de aceptación:**
- Prueba que anular dos veces no duplica el stock.
- Prueba de concurrencia o prueba transaccional que demuestre bloqueo y consistencia.
- Si falla cualquier actualización, no queda parcialmente anulada la venta.
- Se conserva el historial de detalles y el estado de anulación.

### [P1] INV-02 — Anulación de compra con comprobación de stock susceptible a carrera

**Evidencia:** `app/Http/Controllers/Api/CompraApiController.php`, método `destroy()`.

La compra se carga antes de la transacción. Dentro de ella, cada producto se obtiene con `Producto::find()`, se compara el stock y luego se decrementa. La validación evita dejar el stock negativo en un flujo secuencial, pero no bloquea la fila del producto antes de comprobarlo.

**Impacto:** operaciones simultáneas pueden consumir/modificar el mismo stock entre la comprobación y el decremento. También debe verificarse el estado de la compra dentro de la transacción para evitar carreras con dos solicitudes de anulación.

**Recomendación:**
- Bloquear compra y productos afectados dentro de una única transacción.
- Ordenar los productos por ID antes de bloquearlos para reducir riesgo de deadlocks.
- Comprobar stock y estado después de obtener los bloqueos.
- Mantener la regla actual de rechazar la anulación si el inventario ya fue consumido; no forzar stock a cero.

**Criterios de aceptación:**
- Dos anulaciones simultáneas no aplican dos decrementos.
- Una anulación que no pueda completarse no modifica ni stock ni estado.
- La respuesta de negocio es clara cuando el stock disponible es insuficiente.

### [P1] BUY-01 — El servidor confía en total y precios enviados por el frontend

**Evidencia:**
- `app/Http/Requests/CompraRequest.php`: comprueba que `total_compra` coincida con la suma de cantidades y precios recibidos.
- `app/Http/Controllers/Api/CompraApiController.php`: persiste `$request->total_compra` y usa `precio_unitario` recibido para el detalle.

La validación de coincidencia detecta inconsistencias entre campos del mismo request, pero no hace confiables esos valores. Un cliente modificado puede enviar un precio unitario y un total coherentes entre sí, aunque no correspondan a una regla autorizada del sistema.

**Impacto:** compras e informes pueden registrar valores alterados desde un cliente manipulado. En compras, puede ser válido que el operador capture un precio negociado; en ese caso el servidor debe validar y registrar ese precio como dato autorizado, no asumir que es correcto por venir del frontend.

**Recomendación:**
- Definir la fuente autorizada del precio de compra: precio de catálogo, precio negociado ingresado por rol autorizado o ambos con trazabilidad.
- Calcular subtotales y total en backend a partir de los valores validados.
- No usar `total_compra` como valor persistido; como máximo recibirlo para contrastar y devolver error si no coincide.
- Registrar usuario, fecha y, si aplica, precio de catálogo frente a precio negociado.
- Aplicar redondeo y precisión decimal de forma uniforme.

**Criterios de aceptación:**
- El total almacenado siempre es calculado por backend.
- Un total alterado manualmente es ignorado o rechazado.
- El precio negociado, si se permite, pasa por autorización y queda trazable.
- Pruebas cubren decimales, redondeos y cantidades fraccionarias.

### [P1] SEC-01 — El seeder predeterminado crea usuarios con contraseñas conocidas

**Evidencia:** `database/seeders/AsaderoSeeder.php` y `database/seeders/DatabaseSeeder.php`.

El seeder crea usuarios de demostración con contraseñas fijas (`password123` y `QaV2pass123`) y `DatabaseSeeder` lo ejecuta como seeder predeterminado.

**Impacto:** si se ejecuta `db:seed` o `migrate --seed` en un entorno productivo, pueden quedar cuentas conocidas activas. Aunque sean datos de ejemplo, no deben sembrarse automáticamente en producción.

**Recomendación:**
- Separar datos de catálogo indispensables de usuarios y transacciones de demostración.
- Mantener usuarios demo en un seeder exclusivo de local/testing.
- Evitar contraseñas fijas en seeders que puedan ejecutarse en producción.
- Documentar explícitamente qué seeders son seguros para cada entorno.
- Si se requiere usuario inicial en producción, crear un flujo de bootstrap seguro con credencial temporal y cambio obligatorio.

**Criterios de aceptación:**
- Ejecutar el seeder de producción no crea usuarios demo ni contraseñas conocidas.
- Las pruebas pueden sembrar sus usuarios aislados.
- README documenta qué comando ejecutar en local, testing y producción.

### [P1] CI-01 — Playwright continúa fallando en GitHub Actions

**Evidencia:** ejecución frontend asociada al SHA `80fd5aac494fe167468c5b54a293603a5fc26418`:
[GitHub Actions — Playwright Tests](https://github.com/heimarrr/Sistema-Asadero-La75-Front/actions/runs/49959043296).

Los pasos de instalación, lint, build e instalación de navegadores pasan; el paso `Run Playwright tests` falla. El commit indica que se ejecutaron 4/4 E2E localmente, pero la ejecución remota no confirma ese resultado.

**Impacto:** el estado del pipeline no representa una integración estable. No conviene fusionar cambios confiando únicamente en el resultado local.

**Recomendación:**
1. Descargar y revisar el artefacto de Playwright, trazas, screenshots y reporte HTML de esa ejecución.
2. Identificar si el fallo es de entorno, espera/selectores, datos de prueba, disponibilidad de API o configuración.
3. Reproducir localmente con el mismo comando y configuración CI.
4. Corregir la causa raíz; no ocultar el fallo ni marcar el job como permitido.
5. Mantener lint, build y E2E como checks separados y visibles.

**Criterios de aceptación:**
- La última ejecución de `main` queda en verde.
- Los cuatro escenarios E2E pasan en CI, no solo en local.
- Un fallo E2E hace fallar el workflow.
- Los artefactos permiten diagnosticar futuras fallas.

### [P2] DB-02 — Rollback de migración baseline puede eliminar tablas preexistentes

**Evidencia:** el método `up()` usa `Schema::hasTable()` y omite crear tablas que ya existan; el método `down()` recorre los nombres y elimina todas las tablas existentes.

**Impacto:** en una base heredada donde algunas tablas ya existían antes de ejecutar esta migración, un rollback puede borrar tablas que esta migración no creó. La idempotencia del `up()` no garantiza un `down()` seguro.

**Recomendación:**
- No ejecutar rollback en bases con datos sin una estrategia explícita de respaldo y migración.
- Definir cómo se adopta una base existente: baseline de solo referencia, migración de adopción o instalación nueva.
- Evitar que `down()` elimine tablas que no fueron creadas por esa migración; si no puede garantizarse, documentar la migración como irreversible y usar una estrategia controlada.
- Probar upgrade y rollback sobre copias representativas de una base antigua y una base vacía.

**Criterios de aceptación:**
- El procedimiento de actualización no elimina ni reinicia datos existentes.
- Un rollback probado no borra tablas ajenas a la migración.
- El equipo tiene un procedimiento de backup y restauración antes de cambios de esquema.

### [P2] BUY-02 — Validación de compra no comprueba estado ni tipo del producto/proveedor

**Evidencia:** `app/Http/Requests/CompraRequest.php` valida existencia de proveedor y producto, pero no valida que estén activos ni que el producto sea de tipo `insumo`. El modelo de dominio distingue productos `insumo` y `venta`.

**Impacto:** la API podría aceptar compras de productos inactivos o de productos terminados que no deberían comprarse como insumos, según las reglas de negocio definidas.

**Recomendación:**
- Validar proveedor activo y producto activo en backend.
- Validar tipo de producto permitido para compras.
- Confirmar estas reglas con el responsable del negocio antes de bloquearlas definitivamente.
- Mantener las reglas en el backend, no solo en selectores del frontend.

**Criterios de aceptación:**
- Pruebas rechazan proveedor inactivo, producto inactivo y tipo no permitido.
- Los errores se devuelven con estructura consistente de validación.

### [P2] BUY-03 — La fecha de compra enviada no se utiliza

**Evidencia:** `CompraRequest` exige `fecha`, pero `CompraApiController::store()` guarda `Carbon::now('America/Bogota')->toDateString()`.

**Impacto:** el formulario puede aparentar que permite elegir fecha, pero el backend registra otra. Es una inconsistencia funcional y documental.

**Recomendación:**
- Decidir si la fecha es la fecha real de registro o una fecha operativa seleccionable.
- Si es fecha de registro, quitarla del request/formulario y generarla en servidor.
- Si es seleccionable, validar rango y permisos y persistir la fecha autorizada.

**Criterios de aceptación:**
- El contrato API y el formulario tienen el mismo comportamiento.
- Una prueba demuestra qué fecha se almacena en ambos casos de uso.

### [P2] PERF-01 — Listados y dashboard sin límites/paginación

**Evidencia:**
- `CompraApiController::index()` y `VentaApiController::index()` terminan en `get()`.
- `DashboardApiController::index()` carga ventas activas sin límite y calcula serie de ingresos recorriendo esa colección.
- Para administrador, el dashboard obtiene todos los usuarios activos.

**Impacto:** cada vez que crezca el historial, las respuestas aumentarán en tiempo, memoria y transferencia. El dashboard no debería necesitar el histórico completo para presentar un resumen de siete días.

**Recomendación:**
- Añadir paginación del lado servidor en compras y ventas, con filtros por fecha, estado y otros criterios realmente utilizados.
- Calcular agregados del dashboard con consultas SQL agrupadas y acotadas al rango requerido.
- Devolver solo los campos que necesita cada vista.
- Añadir índices que correspondan a filtros y ordenamientos medidos; no crear índices indiscriminadamente.

**Criterios de aceptación:**
- Listados usan paginación y conservan filtros al cambiar de página.
- Dashboard consulta solo el rango necesario y no descarga todo el histórico.
- Prueba de integración verifica estructura de paginación y resultados agregados.

### [P2] SEC-02 — Revisar almacenamiento del token en frontend

**Evidencia de la revisión anterior:** el frontend utiliza token Sanctum almacenado en `localStorage`.

**Impacto:** un XSS exitoso podría leer el token y reutilizarlo. No significa que el sistema tenga un XSS confirmado, pero el almacenamiento incrementa el impacto potencial.

**Recomendación:**
- Evaluar Sanctum SPA basado en cookies `HttpOnly`, `Secure`, `SameSite` y protección CSRF si la topología de dominios lo permite.
- Si se mantiene token bearer, documentar la decisión, limitar alcance/vida útil, revocar tokens al cerrar sesión y reforzar la prevención de XSS.
- Revisar CORS, CSP, HTTPS y configuración de producción.

**Criterios de aceptación:**
- Hay una decisión de arquitectura documentada con amenazas y mitigaciones.
- Logout revoca la credencial según el mecanismo escogido.
- CORS/CSRF/cookies se prueban en el dominio real de despliegue.

### [P2] ARCH-01 — Controladores concentran lógica de dominio

**Evidencia:** `CompraApiController` y `VentaApiController` realizan validación, transacciones, cálculo, movimiento de inventario, persistencia y formato de respuesta.

**Impacto:** las reglas de inventario pueden divergir entre registrar, anular y futuras operaciones. También dificulta probar reglas sin pasar por HTTP.

**Recomendación:**
- Extraer gradualmente servicios de aplicación como `RegistrarCompra`, `AnularCompra`, `RegistrarVenta` y `AnularVenta`, o servicios de dominio equivalentes.
- Centralizar movimientos de inventario y política de bloqueo.
- Mantener controladores delgados y Requests para validación de entrada.
- No introducir una capa de abstracción genérica innecesaria ni reescribir todo el backend.

**Criterios de aceptación:**
- Cada operación de inventario tiene una única implementación reutilizable.
- Pruebas unitarias cubren reglas de negocio y pruebas de integración cubren transacciones.
- La respuesta HTTP actual se conserva o se versiona explícitamente.

### [P2] FE-01 — Componentes/páginas React con demasiadas responsabilidades

**Evidencia de revisión anterior:** páginas como `NuevaVenta.jsx`, `NuevaCompra.jsx` y `Home.jsx` concentran estado, validaciones, cálculos, peticiones y renderizado. El Home ya mejoró al consumir `/dashboard`; no revertir ese avance.

**Impacto:** aumenta el costo de mantenimiento y dificulta probar lógica de forma aislada.

**Recomendación:**
- Extraer hooks para estado y flujo de formularios.
- Extraer servicios API y utilidades puras para cálculos/formateo.
- Separar componentes de formulario, resumen y tablas cuando haya reutilización real.
- Mantener el refactor incremental y basado en pruebas.

**Criterios de aceptación:**
- No cambia el comportamiento funcional existente.
- Cálculos y validaciones críticas tienen pruebas.
- Las páginas dejan de duplicar lógica API y de negocio.

### [P2] DOC-01 — Mantener referencias y documentación alineadas

**Evidencia de revisión anterior:** se encontraron referencias en documentación a archivos que no estaban presentes en el árbol consultado y cifras de pruebas desactualizadas. El README backend más reciente ya actualizó instrucciones y cifras, por lo que este punto debe tratarse como verificación continua, no como regresión confirmada.

**Recomendación:**
- Verificar que cada ruta mencionada en README exista.
- Documentar instalación desde cero, actualización de una base existente, variables de entorno, seeders seguros, pruebas y despliegue.
- Mantener las cifras de pruebas fuera del README si cambian con frecuencia; preferir comandos reproducibles.

**Criterios de aceptación:**
- Un desarrollador puede levantar ambos repos siguiendo únicamente la documentación.
- No hay rutas ni comandos rotos.
- Se distingue claramente entorno local, testing y producción.

### [P2] DEV-01 — Proteger ramas principales y exigir checks

**Evidencia:** las ramas `main` consultadas en ambos repositorios reportan `protected: false`.

**Impacto:** un push directo puede saltarse revisión y checks obligatorios.

**Recomendación:**
- Activar protección de `main` en ambos repositorios.
- Exigir Pull Request y checks de CI exitosos.
- Exigir al menos una revisión cuando exista otro colaborador disponible; si el repositorio es individual, mantener PR y checks obligatorios como mínimo.
- Considerar borrar ramas fusionadas automáticamente.

**Criterios de aceptación:**
- Push directo a `main` queda bloqueado salvo bypass administrativo deliberado.
- Backend y frontend requieren sus workflows en verde antes de fusionar.
- Los cambios se integran mediante PR.

---

## 5. Plan de ejecución recomendado

No implementar todos los hallazgos simultáneamente. Trabajar por entregas pequeñas y verificables.

| Fase | Objetivo | Hallazgos | Prioridad |
|---|---|---|---|
| 0 | Diagnosticar y estabilizar CI frontend | CI-01 | Inmediata |
| 1 | Proteger datos y cuentas | DB-01, SEC-01, DB-02 | Muy alta |
| 2 | Garantizar inventario consistente | INV-01, INV-02 | Muy alta |
| 3 | Hacer autoritativas las compras | BUY-01, BUY-02, BUY-03 | Alta |
| 4 | Mejorar rendimiento | PERF-01 | Media |
| 5 | Modularizar sin reescribir | ARCH-01, FE-01 | Media |
| 6 | Endurecer operación | SEC-02, DOC-01, DEV-01 | Alta antes de producción |

### Orden detallado

**Fase 0 — CI frontend**
1. Obtener el reporte/artefacto de Playwright de la ejecución fallida.
2. Reproducir el fallo localmente con configuración equivalente.
3. Corregir la causa y ejecutar lint, build y E2E.
4. Confirmar workflow verde en GitHub.

**Fase 1 — Base de datos y seeding**
1. Diseñar las claves foráneas y reglas de borrado.
2. Definir la estrategia de adopción de bases existentes.
3. Separar seeders de demo y de producción.
4. Añadir pruebas de migración desde base vacía.
5. Probar el procedimiento sobre una copia de la base actual.

**Fase 2 — Inventario y concurrencia**
1. Implementar bloqueo consistente para anular venta.
2. Implementar bloqueo consistente para anular compra.
3. Asegurar que estado del documento y stock se actualicen en la misma transacción.
4. Añadir pruebas de idempotencia, stock insuficiente y concurrencia.
5. Extraer servicios solo cuando las reglas estén claras y probadas.

**Fase 3 — Compras**
1. Acordar la política de precio de compra.
2. Calcular el total en servidor.
3. Validar proveedor y productos activos y tipo permitido.
4. Alinear fecha del formulario con el comportamiento backend.
5. Añadir pruebas de manipulación del request.

**Fase 4 — Rendimiento**
1. Medir consultas reales.
2. Paginación en listados.
3. Dashboard con agregaciones SQL y rango acotado.
4. Añadir índices basados en consultas y planes de ejecución.

**Fase 5 — Mantenibilidad**
1. Extraer casos de uso backend en pequeñas unidades.
2. Separar hooks/servicios/utilidades frontend.
3. No cambiar API y UI al mismo tiempo si no es necesario.
4. Ejecutar pruebas tras cada refactor.

**Fase 6 — Producción**
1. Decidir estrategia Sanctum/token.
2. Proteger ramas y exigir CI.
3. Documentar despliegue, backups, restauración y monitoreo.
4. Verificar HTTPS, CORS, CSRF, CSP, logs y secretos.

---

## 6. Reglas para los agentes de OpenCode

Este documento es un diagnóstico, no permiso para modificar el repositorio automáticamente.

### Roles sugeridos

- **Orquestador:** divide el trabajo, conserva el alcance y exige aprobación.
- **Backend reviewer:** verifica reglas Laravel, transacciones, validaciones y contratos API.
- **Database reviewer:** verifica migraciones, FKs, índices, compatibilidad y rollback.
- **Frontend reviewer:** revisa React, API client, formularios, accesibilidad y Playwright.
- **QA reviewer:** diseña pruebas de regresión, integración y E2E.
- **Security reviewer:** revisa autenticación, autorización, secretos y configuración de producción.

Los agentes deben desafiar las conclusiones de esta auditoría con el código actual. Si un hallazgo ya fue corregido en un commit posterior, deben marcarlo como **RESUELTO** y adjuntar evidencia, no reimplementarlo.

### Permisos y límites

1. Primera pasada exclusivamente de lectura.
2. No modificar archivos ni ejecutar migraciones sobre bases con datos.
3. No borrar, truncar, resetear ni recrear la base real.
4. No actualizar dependencias masivamente como parte de una corrección funcional.
5. No cambiar contratos API sin documentar impacto en frontend.
6. No introducir microservicios, Kubernetes, colas o infraestructura nueva sin una necesidad medida.
7. No realizar refactors amplios mezclados con correcciones de bugs.
8. No marcar una tarea como terminada solo porque compila: debe pasar los criterios de aceptación.
9. No desactivar pruebas, reducir aserciones ni silenciar errores para conseguir CI verde.
10. Toda modificación debe estar en una rama de trabajo y pasar revisión antes de integrarse.

### Flujo obligatorio por hallazgo

1. **Revalidar:** inspeccionar el HEAD actual y comprobar si el hallazgo sigue vigente.
2. **Evidenciar:** indicar archivo, método, comportamiento actual y riesgo.
3. **Proponer:** describir solución mínima, alternativas y posibles efectos secundarios.
4. **Planificar:** listar archivos que cambiarían y pruebas necesarias.
5. **Esperar aprobación humana:** no empezar a editar antes de recibirla.
6. **Implementar:** una tarea o grupo pequeño por commit.
7. **Verificar:** ejecutar pruebas relevantes y suite completa cuando corresponda.
8. **Revisar:** un agente distinto debe buscar regresiones.
9. **Reportar:** incluir cambios, pruebas ejecutadas, resultados, limitaciones y riesgos pendientes.

### Plantilla de reporte por tarea

```md
## Hallazgo: [ID y título]
- Estado: PENDIENTE | EN PROGRESO | RESUELTO | NO APLICA
- Evidencia actual:
- Archivos afectados:
- Solución propuesta:
- Riesgos:
- Criterios de aceptación:
- Pruebas añadidas/modificadas:
- Comandos ejecutados:
- Resultado:
- Revisión independiente:
- Aprobación humana:
```

---

## 7. Prompt inicial para OpenCode

Usa este prompt para iniciar la auditoría supervisada. No le pidas al agente que implemente todavía:

```text
Lee el documento docs/auditoria/PROJECT_ASSESSMENT_V3.md y realiza una revalidación técnica de sus hallazgos contra el estado ACTUAL de los repositorios backend y frontend.

MODO: auditoría de solo lectura. PROHIBIDO modificar archivos, crear commits, ejecutar migraciones destructivas o alterar bases de datos.

Objetivos:
1. Verificar cada hallazgo por su ID y clasificarlo como VIGENTE, RESUELTO, PARCIAL o NO APLICA.
2. Citar archivo, método y evidencia concreta del código actual.
3. Detectar cambios recientes que esta auditoría no contemple.
4. Revisar especialmente las operaciones transaccionales de compras/ventas, las claves foráneas, los seeders, el cálculo de totales, la paginación y el workflow Playwright.
5. Consultar resultados reales de CI; no asumir que un commit que dice "tests passed" equivale a un workflow verde.
6. No proponer reescrituras ni infraestructura innecesaria.

Entrega:
- PROJECT_ASSESSMENT_V3_REVALIDATION.md
- Matriz de hallazgos con estado, severidad, evidencia y criterio de aceptación.
- Top 5 de riesgos actuales.
- Plan de trabajo ordenado por dependencias.
- Lista de pruebas que faltan.

Al terminar, detente y espera aprobación humana. No implementes cambios.
```

## 8. Definición de “listo para producción”

No declarar el proyecto listo hasta cumplir, como mínimo:

- [ ] Migraciones reproducibles desde una base vacía.
- [ ] Relaciones e integridad de datos garantizadas por la base de datos.
- [ ] Procedimiento de actualización de bases existentes probado y respaldado.
- [ ] Ninguna cuenta demo ni contraseña conocida en producción.
- [ ] Registro y anulación de compras/ventas atómicos e idempotentes.
- [ ] Totales y subtotales calculados/validados en backend.
- [ ] Validación de roles y permisos en todas las rutas sensibles.
- [ ] Listados paginados y dashboard acotado.
- [ ] Lint, build, pruebas backend y E2E verdes en CI.
- [ ] Ramas principales protegidas.
- [ ] HTTPS, CORS, CSRF/CSP y manejo de tokens revisados.
- [ ] Backups y restauración probados.
- [ ] Documentación de instalación, despliegue y recuperación actualizada.

---

## 9. Conclusión

El proyecto ya superó la etapa de prototipo básico: cuenta con separación frontend/backend, autenticación, control de roles, operaciones de inventario transaccionales en parte del flujo y pruebas automatizadas. El siguiente salto de calidad no consiste en añadir más tecnologías, sino en hacer que la base de datos, el backend y las pruebas garanticen las mismas reglas.

**Orden recomendado:** primero corregir y estabilizar Playwright; después integridad de datos y credenciales demo; luego concurrencia de anulaciones y autoridad del cálculo de compras. Una vez esas bases estén firmes, abordar paginación, modularización y endurecimiento de producción.
