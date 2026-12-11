# Ampliación del sistema — Asociación Qory Maky (queso pasteurizado y queso Paria)

> **Estado (fase 2 · pendiente):** este documento es la especificación de lo que falta construir.
> Ya está hecho: el pago diario, semanal y mensual de cada ganadero dentro de *Recepción de leche* (parte del módulo 2).
> Falta: registrar los pagos y saldos de cada ganadero, y los módulos 1, 3, 4, 5 y 6.

| # | Módulo | Estado |
|---|---|---|
| 1 | Insumos, compras y recetas por kg | Pendiente |
| 2 | Pagos a ganaderos | **Parcial** (cálculo del pago listo; faltan registrar pagos y saldo) |
| 3 | Ventas a crédito y cobranza | Pendiente |
| 4 | Control de calidad por lote | Pendiente |
| 5 | Equipos y mantenimiento | Pendiente |
| 6 | Gastos y estado de resultados | Pendiente |

## Alcance
La planta produce exclusivamente **queso pasteurizado** y **queso Paria**. Los módulos añadidos deben integrarse con acopio/recepción, producción por lote, inventario, ventas, clientes y reportes existentes.

## 1. Insumos y compras / recetas por kilogramo
- Catálogo de insumos (leche, sal, cuajo, cloruro de calcio, empaques y otros consumibles), unidades y stock mínimo.
- Compras con proveedor, fecha, cantidades, precio unitario, total, comprobante y responsable.
- Kardex de insumos: entradas por compra, salidas por producción, ajustes y saldo.
- Receta configurable para cada producto (Queso pasteurizado y Queso Paria): insumo, cantidad requerida por kg producido, unidad y costo estimado.
- Calcular costo de receta por kg y costo real del lote con consumos registrados.
- No asumir cantidades técnicas de recetas; la planta debe ingresar/validar sus propias fórmulas.

## 2. Pagos a ganaderos
- Identificar ganadero/proveedor y asociar recepciones de leche.
- Liquidación por periodo: litros aceptados, precio por litro, bonificaciones/descuentos y monto neto.
- Pagos parciales o completos, fecha, método, referencia y usuario que registra.
- Saldo pendiente, historial y reporte de liquidaciones por ganadero/periodo.
- Evitar contabilizar dos veces recepciones o pagos.

## 3. Ventas a crédito y cobranza
- Ventas con modalidad contado/crédito, fecha de vencimiento, monto inicial, pagos/abonos y saldo.
- Cobranza: fecha, importe, método, referencia y responsable.
- Estado de cuenta del cliente, vencidos y antigüedad de deuda.
- Mantener detalle por producto y lote cuando sea posible (queso pasteurizado/Paria).
- Anular venta debe revertir correctamente el stock y respetar pagos/cobros registrados; auditar la acción.

## 4. Control de calidad por lote
- Vinculado a lote de producción; productos permitidos: queso pasteurizado y queso Paria.
- Checklist y registros configurables: temperatura, apariencia/color, olor, textura, sabor (cuando corresponda), peso/rendimiento, observaciones y responsable.
- Estado: pendiente, aprobado, observado o rechazado; fecha/hora y trazabilidad.
- No liberar lote rechazado para venta; lote observado requiere decisión documentada.
- Campos y límites técnicos deben configurarse según los procedimientos reales de la planta, sin inventar normas o valores.

## 5. Equipos y mantenimiento
- Catálogo: código, equipo, marca/modelo, ubicación, fecha de adquisición, estado y observaciones.
- Plan preventivo: actividad, frecuencia, última ejecución, próxima fecha y responsable.
- Registro de mantenimiento correctivo/preventivo, diagnóstico, trabajo realizado, repuestos y costo.
- Alertas de próximos vencimientos y equipos fuera de servicio.

## 6. Gastos y estado de resultados
- Registro de gastos con categoría, fecha, descripción, monto, proveedor opcional, comprobante, método de pago y responsable.
- Categorías configurables (energía, agua, transporte, salarios, mantenimiento, empaques, combustible, otros).
- Reporte por periodo: ventas netas, costo de productos vendidos, costo de leche/insumos, gastos operativos, utilidad bruta y neta.
- Separar flujo de caja de resultados devengados; mostrar cuentas por cobrar y cuentas por pagar.
- No estimar costos si faltan datos: mostrar advertencia y explicar qué registros faltan.

## Relaciones y flujo operativo
1. Recepción de leche y control de calidad de leche.
2. Compra/stock de insumos y liquidación de ganaderos.
3. Producción: receta, consumos, lote y costo.
4. Control de calidad y liberación del lote.
5. Inventario de producto terminado.
6. Venta al contado/crédito y cobranza.
7. Gastos, mantenimiento y reportes financieros.

## Menú sugerido
- Acopio: Ganaderos, Recepción, Liquidaciones y pagos.
- Producción: Lotes, Recetas, Insumos y Compras.
- Calidad: Control por lote.
- Comercial: Clientes, Ventas, Créditos y Cobranza.
- Planta: Equipos y Mantenimiento.
- Administración: Gastos, Estado de resultados y Reportes.

## Datos a confirmar antes de automatizar cálculos
- Recetas exactas y cantidades por kg de cada queso.
- Rendimiento real por litros de leche/kg por tipo de queso.
- Precio pagado por litro, bonificaciones y descuentos.
- Política de crédito, vencimientos y métodos de pago.
- Parámetros y formatos de control de calidad.
- Categorías contables y criterio para costos/estado de resultados.
