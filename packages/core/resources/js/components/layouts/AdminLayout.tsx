import { Menu, X } from 'lucide-react'
import { type PropsWithChildren, useRef, useState } from 'react'

import { AdminBrand, Sidebar } from '@components/Sidebar'
import { ThemeProvider } from '@components/ThemeProvider'
import { Toaster } from '@ui/sonner'

export function AdminLayout({ children }: PropsWithChildren) {
    const [expanded, setExpanded] = useState(false)
    const toggle = useRef<HTMLButtonElement>(null)

    return (
        <ThemeProvider>
            <Toaster position="bottom-right" />
            <div
                className="flex h-dvh flex-col bg-gray-50 dark:bg-gray-950 lg:flex-row"
                onKeyDown={event => {
                    if (expanded && event.key === 'Escape') {
                        setExpanded(false)
                        toggle.current?.focus()
                    }
                }}
            >
                <header className="mx-3 mt-3 flex h-14 shrink-0 items-center justify-between rounded-2xl border border-gray-100 bg-white pl-3 pr-1.5 shadow-sm dark:border-gray-800 dark:bg-gray-900 lg:hidden">
                    <AdminBrand />
                    <button
                        ref={toggle}
                        type="button"
                        className="flex h-11 items-center gap-2 rounded-xl px-2 text-sm font-medium text-gray-800 hover:bg-gray-100 dark:text-white dark:hover:bg-gray-800"
                        aria-expanded={expanded}
                        aria-controls="admin-navigation"
                        onClick={() => setExpanded(open => !open)}
                    >
                        {expanded ? 'Close' : 'Menu'}
                        {expanded ? <X aria-hidden size={22} /> : <Menu aria-hidden size={22} />}
                    </button>
                </header>
                <div
                    id="admin-navigation"
                    className={expanded ? 'flex min-h-0 flex-1 p-3 lg:flex-none lg:p-0' : 'hidden lg:flex'}
                    onClickCapture={event => {
                        if (event.target instanceof Element && event.target.closest('a[href]')) setExpanded(false)
                    }}
                >
                    <Sidebar />
                </div>
                <main className={`min-h-0 min-w-0 flex-1 overflow-auto ${expanded ? 'hidden lg:block' : ''}`}>
                    {children}
                </main>
            </div>
        </ThemeProvider>
    )
}
