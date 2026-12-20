/*
 * Per-image alt text buttons for core45/filament-spatie-media-alt.
 *
 * The hint action of every upload field with alt text editing carries a
 * `data-filament-spatie-media-alt` attribute (JSON) that lists the field's
 * saved media the user may edit. This script puts one button on each matching
 * image in the FilePond preview and opens the hint action's modal scoped to
 * that image. Anything it cannot resolve is skipped without an error.
 */
;(() => {
    if (window.FilamentSpatieMediaAlt) {
        window.FilamentSpatieMediaAlt.scheduleScan()

        return
    }

    const ATTRIBUTE = 'data-filament-spatie-media-alt'
    const BUTTON_CLASS = 'fi-fsma-preview-btn'
    const ICON =
        '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 0 1 .865-.501 48.172 48.172 0 0 0 3.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z"/></svg>'

    const readConfig = (element) => {
        try {
            const config = JSON.parse(element.getAttribute(ATTRIBUTE) ?? '')

            return config &&
                typeof config.action === 'string' &&
                typeof config.argument === 'string' &&
                config.media !== null &&
                typeof config.media === 'object'
                ? config
                : null
        } catch {
            return null
        }
    }

    /**
     * The media uuid of one FilePond item, resolved the way Filament itself
     * resolves state keys: FilePond file source (a URL) -> Filament's
     * `uploadedFileIndex` -> state key, which is the media uuid.
     */
    const uuidOf = (item, uploadData) => {
        const id = (item.id ?? '').replace(/^filepond--item-/, '')
        let file = null

        try {
            file = id ? uploadData.pond.getFile(id) : null
        } catch {
            return null
        }

        if (!file || typeof file.source !== 'string') {
            return null
        }

        const key = uploadData.uploadedFileIndex?.[file.source]

        return typeof key === 'string' ? key.toLowerCase() : null
    }

    const createButton = () => {
        const button = document.createElement('button')
        button.type = 'button'
        button.className = BUTTON_CLASS
        button.innerHTML = ICON

        // FilePond starts dragging (reorder) and activates items on pointer
        // and click events of the item; keep those to the button.
        for (const type of ['pointerdown', 'mousedown', 'touchstart']) {
            button.addEventListener(type, (event) => event.stopPropagation())
        }

        button.addEventListener('click', (event) => {
            event.preventDefault()
            event.stopPropagation()
            openModal(button)
        })

        return button
    }

    const openModal = (button) => {
        const configElement = button.closest('.fi-fo-field')?.querySelector(`[${ATTRIBUTE}]`)
        const config = configElement ? readConfig(configElement) : null
        const uuid = button.dataset.uuid
        const wireId = configElement?.closest('[wire\\:id]')?.getAttribute('wire:id')
        const component = wireId && window.Livewire ? window.Livewire.find(wireId) : null

        if (!config || !uuid || !component) {
            return
        }

        try {
            component.mountAction(config.action, { [config.argument]: uuid }, config.context ?? {})
        } catch (error) {
            console.error('[filament-spatie-media-alt] Could not open the alt text modal.', error)
        }
    }

    const syncField = (configElement) => {
        const config = readConfig(configElement)
        const field = configElement.closest('.fi-fo-field')

        if (!field) {
            return
        }

        for (const root of field.querySelectorAll('.filepond--root')) {
            const host = root.closest('[x-data]')
            let uploadData = null

            try {
                uploadData = host && window.Alpine ? window.Alpine.$data(host) : null
            } catch {
                uploadData = null
            }

            for (const item of root.querySelectorAll('.filepond--item')) {
                let button = item.querySelector(`:scope > .${BUTTON_CLASS}`)
                const uuid = config && uploadData?.pond ? uuidOf(item, uploadData) : null

                if (!uuid || !Object.prototype.hasOwnProperty.call(config.media, uuid)) {
                    button?.remove()

                    continue
                }

                if (!button) {
                    button = createButton()
                    item.appendChild(button)
                }

                const isMissing = config.media[uuid] !== true
                const label = String(isMissing ? config.missingLabel : config.label)

                button.dataset.uuid = uuid
                button.classList.toggle('fi-fsma-missing', isMissing)

                if (button.title !== label) {
                    button.title = label
                    button.setAttribute('aria-label', label)
                }
            }
        }
    }

    const scan = () => {
        for (const element of document.querySelectorAll(`[${ATTRIBUTE}]`)) {
            syncField(element)
        }

        // Buttons whose field lost its attribute (record deleted, field
        // disabled, permission gone).
        for (const button of document.querySelectorAll(`.${BUTTON_CLASS}`)) {
            const field = button.closest('.fi-fo-field')

            if (!field || !field.querySelector(`[${ATTRIBUTE}]`)) {
                button.remove()
            }
        }
    }

    let isScanScheduled = false

    const scheduleScan = () => {
        if (isScanScheduled) {
            return
        }

        isScanScheduled = true

        requestAnimationFrame(() => {
            isScanScheduled = false
            scan()
        })
    }

    for (const type of ['FilePond:init', 'FilePond:addfile', 'FilePond:updatefiles', 'FilePond:reorderfiles', 'FilePond:removefile', 'FilePond:processfile']) {
        document.addEventListener(type, scheduleScan)
    }

    document.addEventListener('livewire:navigated', scheduleScan)

    // Livewire morphs change the attribute (e.g. after saving a text), and
    // FilePond adds items after its own asynchronous file loading.
    new MutationObserver(scheduleScan).observe(document.documentElement, {
        subtree: true,
        childList: true,
        attributes: true,
        attributeFilter: [ATTRIBUTE],
    })

    window.FilamentSpatieMediaAlt = { scan, scheduleScan }

    scheduleScan()
})()
