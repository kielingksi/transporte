<x-filament-panels::page>
    <style>
        .fi-page:has(iframe) .fi-page-header-main-ctn { gap: 0; }
        .fi-page:has(iframe) .fi-page-content { padding: 0; }
        body:has(iframe) { overflow: hidden; }
    </style>
    <iframe
        src="{{ $destino }}"
        title="{{ $this->getTitle() }}"
        style="display: block; width: 100%; height: calc(100dvh - 4rem); border: 0; background: #fff;"
    ></iframe>
</x-filament-panels::page>
