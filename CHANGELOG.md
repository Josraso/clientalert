# Cambios

## 2.0.0 — 2026-12-29

Módulo rehecho: más sencillo y sin marcar a clientes normales.

- Detección automática al entrar cada pedido. Avisa si los datos coinciden con los de un cliente marcado, si se usa el mismo DNI o teléfono con varios correos, si hay pedidos anteriores cancelados o fallidos, o si coinciden dos señales leves (primer pedido alto, varios pedidos en 24 horas, países distintos).
- El aviso dice siempre el motivo y se resuelve en el propio pedido: está bien, no avisar más de ese cliente o marcarlo. Nunca bloquea la compra ni marca al cliente por su cuenta.
- Las notas de cliente llevan motivo, quién la puso y cuándo.
- Columna «Alerta» en el listado de pedidos y lista de pedidos por revisar en la configuración.
- El correo de aviso ya llega.
- El aviso ya no sale repetido en la página de pedido.
- Compatible con PrestaShop 9.
- Se quitan la puntuación de riesgo, la IP, la huella del navegador, las relaciones por nombre o ciudad y las estadísticas. Al actualizar se borran esos datos y las alertas automáticas antiguas; se conservan las notas escritas a mano y los fraudes confirmados.
- Al borrar un cliente se borran sus notas y avisos.
- Actualizaciones desde la propia tienda.

## 1.3.0

- Versión anterior: alertas de cliente con puntuación de riesgo, relaciones entre clientes y estadísticas.
