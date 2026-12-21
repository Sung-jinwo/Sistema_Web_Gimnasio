# SIGG — Sistema de interfaz

Decisiones de diseño del Sistema Integral de Gestión para Gimnasios (Laravel 12 + Blade + Alpine.js + Tailwind 4). Aplicar esto antes de generar cualquier UI nueva.

## Dirección y sensación

- **Quién**: personal de recepción/ventas de gimnasio en turno real — una mano en el teclado, otra en touch; consulta y registra rápido (cobrar, congelar, abrir caja).
- **Sensación**: operativa, densa pero calmada; herramienta de mostrador, no brochure. Nada de marketing.
- **Paleta (del dominio, NO cambiar)**: canvas `gray-50` (#f9fafb), superficies blancas `bg-white`, acento único **rosa** `pink-600/700` (CTAs, links, focus rings `focus:ring-pink-500`). Cabeceras de modal con degradado por contexto: `from-{purple|blue|green|red|orange|indigo}-600 to-…-700`. Gris construye estructura; el color comunica estado/acción.
- **Badges de estado**: success=verde, warning=amarillo, danger=rojo, info=azul (nunca otros).
- **Tipografía**: Inter (`--font-sans`), pesos 300–700. Jerarquía por peso+color, no solo tamaño: valor `600/primary` · label `500/secondary` · meta `400/muted`.

## Estructura de profundidad y espaciado

- **Estrategia de depth: sombras sutiles** (no bordes gruesos ni mixed): tarjetas `shadow-sm`, paneles/modales `shadow-lg`. Bordes = divisores `border-gray-200` a baja intensidad; inputs `border border-gray-300` (más oscuros que su entorno, se "hunden").
- **Base de espaciado: 4px** (Tailwind). Componentes: `gap-3` (12px) en acciones, `gap-4` (16px) en formularios, `p-4 sm:p-6` dentro de modales, página `p-4 lg:p-8`.
- **Radio**: `rounded-lg` (8px) para tarjetas, inputs y botones; `rounded-xl` (12px) para paneles modales.
- **Breakpoints clave**: `sm:640` (cambios de layout), `lg:1024` (sidebar), y regla `max-width: 767px` en CSS inline del layout → tarjetas y modal centrado con margen seguro.

## Jerarquía y densidad

- **Título de página**: `text-xl lg:text-2xl font-bold` (en `partials/header`, con `page-title`/`page-subtitle`).
- **Título de modal**: `text-lg sm:text-xl font-bold` (modal-form) / `text-base sm:text-lg` (modal). Subtítulo `text-sm`.
- **Focal por vista**: un CTA primario rosa por modal/zona; lo demás se demota (secundario = outline gris).
- **Densidad**: workbench — toolbars compactas (`gap-2/3`), tablas densas; en móvil se libera aire (`p-4`, stacking).

## Patrones de componente (medidas recordables)

### Modal — panel (`.sigg-modal-panel`, componentes `x-modal`/`x-modal-form`)
```
overlay: fixed inset-0 bg-black/50 flex center z-50 p-4 · overscroll-behavior: contain
panel:   w-full + size (max-w-sm|md|lg|xl|2xl|3xl|4xl|5xl|full) · max-h-[90dvh] SIEMPRE
         overflow-hidden flex flex-col · shadow-lg · rounded-lg
header:  px-4 sm:px-6 py-3 sm:py-4 · gradient-header · flex-shrink-0
         inner: flex items-center justify-between gap-3 · texto min-w-0 break-words
         cerrar: w-11 h-11 (44px) + aria-label="Cerrar modal"
body:    flex-1 min-h-0 overflow-y-auto p-4 sm:p-6   ← scroll interno OBLIGATORIO
footer:  px-4 sm:px-6 py-3 sm:py-4 border-t bg-gray-50 flex-shrink-0
```
- **Móvil ≤767px** (CSS del layout): diálogo centrado — overlay `padding:.75rem; align-items:center`, panel `max-height:calc(100dvh - 1.5rem); border-radius:.75rem` y scroll interno. Nunca se ancla debajo del header.
- **Scroll del fondo bloqueado** con modal abierto (`html.sigg-bloqueado` — via MutationObserver en `siggModales.sincronizar()`).

### Fila de acciones de modal (patrón OBLIGATORIO)
```html
<div class="flex flex-col sm:flex-row gap-3 pt-4">
    <button class="flex-1 min-h-[44px] px-4 py-2 border ... ">Cancelar</button>
    <button class="flex-1 min-h-[44px] px-4 py-2 bg-{color}-600 ...">Confirmar</button>
</div>
```
- Móvil: apilados, full-width (primario abajo, al alcance del pulgar). `sm+`: lado a lado con `flex-1`.
- **Nunca** `flex gap-3` solo (verificado con grep: 0 ocurrencias).

### Targets táctiles
- Todo botón de acción de modal y inputs de búsqueda: **`min-h-[44px]`** (WCAG 44×44).
- Botones-ícono de fila en tablas: `.btn-accion` 2rem visual (aceptable en desktop); en móvil pasan a controles de 44px con el texto de `title` visible y `aria-label` equivalente.

### Tablas → tarjetas (móvil ≤767px)
- Script `siggEtiquetas()` convierte tablas a `.responsive-cards`; filas = tarjetas blancas `border rounded-lg shadow-sm`, labels vía `data-label`.
- Tabla anidada dentro de tarjeta → `display:block; overflow-x:auto` (nunca desbordar).
- Filas con muchas columnas: usar `data-card="compacta"` + `data-card-rol` (secundario oculto tras "Ver más").

### Formularios en modal
- Grids **siempre** `grid-cols-1 …` con responsive: `grid grid-cols-1 sm:grid-cols-2` (nunca `grid-cols-2` fijo dentro de modal).
- Inputs `w-full min-w-0`; textarea `w-full`.
- Replicar en HTML los límites del `FormRequest` (`required`, `min/max`, `minlength/maxlength`, `type`, `inputmode`) para obtener teclado móvil y respuesta inmediata; el servidor conserva la validación autoritativa.
- La clase `sigg-validado` se añade tras intentar enviar: solo entonces se resaltan controles `:invalid`, se enfoca el primero y se expone `aria-invalid`.

### Detalles y regreso
- Las fichas extensas permanecen como páginas enlazables; no convertirlas en modales. En móvil, plegar acciones auxiliares/documentos y dejar identidad, estado y acción principal visibles.
- Regreso mediante `x-back-link`: target mínimo 44px, focus ring rosa y desplazamiento leve de flecha en hover/focus; respeta `prefers-reduced-motion`.
- Cada navegación reinicia el scroll de `.sigg-contenido` para que el encabezado y el regreso nunca aparezcan fuera de pantalla.

### Documentos PDF de alumnos
- Reproducir cada DOCX de referencia por separado, sin imponer encabezado ni paleta compartidos.
- Boleta: A4 angosto, logo centrado, dirección/teléfono, separadores punteados, detalle compacto y pie centrado.
- Contrato: carta, Arial, título centrado subrayado, rótulos blancos sobre resaltado negro, campos subrayados, cláusulas justificadas y logo junto a las firmas.
- Mantener los valores del alumno, documento, membresía, vigencia y medio de pago dinámicos; los assets de marca y casillas provienen de los DOCX de referencia.

## Movimiento

- Modal: Alpine `x-transition` — enter `ease-out 200ms` (opacity + `translate-y-3 scale-95` → 0/100), leave `150ms`. Nunca desde `scale(0)`.
- Navegación: View Transitions **por defecto** (sin animaciones personalizadas → crossfade sin parpadeo blanco) + `::view-transition { background: #f9fafb }` de seguridad; reduced-motion → `navigation: none` (instantáneo). Topbar de progreso + **Skeleton UI** en `.sigg-contenido` (evento `navegando-iniciar` a los 250ms, clase `sigg-skeleton-row`, `aria-hidden`) como respaldo. **Prerender** (Speculation Rules, `eagerness: moderate`) hace la mayoría de las navegaciones casi instantáneas. **Nunca** spinner giratorio ni overlay a pantalla completa. El sidebar se pinta por CSS por defecto en desktop (no depende de Alpine) para evitar el flash "nav no se muestra". El skeleton respeta `prefers-reduced-motion` y `data-no-loader`.
- `prefers-reduced-motion: reduce` desactiva animaciones (reglas existentes en el layout).
- CSS de CDN **nunca render-blocking**: patrón `media="print" onload="this.media='all'"` + `<noscript>`; CSS crítico (fondo #f9fafb) al inicio del `<head>`.

## Reglas duras (no violar)

- Formularios crear/editar **siempre en modal** (`x-modal-form`), nunca vistas separadas.
- Un solo acento (rosa); no inventar colores nuevos ni gradients decorativos.
- Toda fila de acciones de modal pasa el test: apilada en móvil, `min-h-44`, `flex-1`.
- Usar componentes existentes (`x-modal`, `x-modal-form`, `x-badge`, `x-table`, `x-icon-*`); **no** convertir botones de modal a `x-button` (su variant primary es morada y rompería el rosa del sistema).
- Estados completos en interactivos: default/hover/active/focus/disabled + loading (`disabled:opacity-50 disabled:cursor-wait`).
