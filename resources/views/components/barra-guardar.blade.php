{{-- Botón de guardar que se queda pegado abajo, a la mano del pulgar (encima de la barra de navegación en celular). --}}
<div {{ $attributes->merge(['class' => 'sticky bottom-[calc(4.5rem+env(safe-area-inset-bottom))] z-10 -mx-4 border-t border-brand-100 bg-paper/95 px-4 py-3 backdrop-blur sm:mx-0 sm:rounded-2xl sm:border lg:bottom-4']) }}>
    {{ $slot }}
</div>
