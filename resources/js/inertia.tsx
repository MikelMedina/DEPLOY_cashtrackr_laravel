/// <reference types="vite/client" />
import { createInertiaApp } from '@inertiajs/react'


createInertiaApp({
    title: title => `CashTrackr - ${title}`,
    strictMode: true,
    pages: {
        path: './Pages',
        extension: '.tsx',
    },
})