import '@blocknote/core/fonts/inter.css';
import '@blocknote/mantine/style.css';

import type { Block } from '@blocknote/core';
import { withCollaboration } from '@blocknote/core/yjs';
import { BlockNoteView } from '@blocknote/mantine';
import { useCreateBlockNote, useEditorChange } from '@blocknote/react';
import { HocuspocusProvider } from '@hocuspocus/provider';
import { router, usePage } from '@inertiajs/react';
import type { Awareness } from 'y-protocols/awareness';
import { useEffect, useMemo, useRef, useState } from 'react';
import * as Y from 'yjs';

import AppLayout from '@/layouts/app';
import type { PageNode } from '@/lib/tree';
import { token as tokenRoute, update as updateRoute } from '@/routes/pages';

type PageProps = {
    page: {
        uuid: string;
        type: string;
        title: string;
        icon: string | null;
        content: Block[] | null;
    };
    tree: PageNode[];
};

type AuthProps = {
    auth: {
        user: {
            id: number;
            name: string;
        };
    };
};

const theme = {
    colors: {
        editor: {
            text: 'oklch(0.21 0 0)',
            background: 'transparent',
        },
        menu: {
            text: 'oklch(0.21 0 0)',
            background: 'oklch(1 0 0)',
        },
        tooltip: {
            text: 'oklch(1 0 0)',
            background: 'oklch(0.21 0 0)',
        },
        hovered: {
            text: 'oklch(0.21 0 0)',
            background: 'oklch(0.975 0 0)',
        },
        selected: {
            text: 'oklch(0.21 0 0)',
            background: 'oklch(0.95 0.05 260)',
        },
        disabled: {
            text: 'oklch(0.5 0 0)',
            background: 'oklch(0.975 0 0)',
        },
        shadow: 'oklch(0 0 0 / 0.1)',
        border: 'oklch(0.915 0 0)',
    },
    borderRadius: 4,
    fontFamily: { default: 'Instrument Sans, ui-sans-serif, system-ui, sans-serif' },
};

type ConnectionStatus = 'connecting' | 'connected' | 'disconnected';

function realtimeUrl(): string {
    const url = new URL(window.location.origin);
    const protocol = url.protocol === 'https:' ? 'wss:' : 'ws:';

    return `${protocol}//${url.host}/realtime`;
}

async function fetchToken(pageUuid: string): Promise<string> {
    const response = await fetch(tokenRoute.url({ page: pageUuid }), {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
    });

    if (!response.ok) {
        throw new Error('failed to fetch realtime token');
    }

    const body = (await response.json()) as { token: string };

    return body.token;
}

const PRESENCE_COLORS = [
    '#f97316',
    '#10b981',
    '#3b82f6',
    '#8b5cf6',
    '#ec4899',
    '#14b8a6',
];

function presenceColor(userId: number): string {
    return PRESENCE_COLORS[userId % PRESENCE_COLORS.length];
}

export default function Show() {
    const { page, tree } = usePage().props as unknown as PageProps;
    const { auth } = usePage().props as unknown as AuthProps;

    const [title, setTitle] = useState(page.title);
    const [status, setStatus] = useState<ConnectionStatus>('connecting');
    const [peers, setPeers] = useState<{ id: number; name: string; color: string }[]>([]);
    const inputRef = useRef<HTMLInputElement>(null);
    const timer = useRef<number | null>(null);
    const providerRef = useRef<HocuspocusProvider | null>(null);

    const [provider, ydoc] = useMemo(() => {
        // eslint-disable-next-line no-new
        const doc = new Y.Doc();
        const p = new HocuspocusProvider({
            url: realtimeUrl(),
            name: `monot/${page.uuid}`,
            document: doc,
            token: () => fetchToken(page.uuid),
            onStatus: ({ status: next }) => setStatus(next),
            onAuthenticationFailed: () => {
                // Re-issue a fresh short-lived token and re-authenticate;
                // authenticate() re-calls the token function.
                p.authenticate().catch(() => setStatus('disconnected'));
            },
        });
        providerRef.current = p;

        return [p, doc] as const;
        // Reconnect the realtime session when navigating between pages.
    }, [page.uuid]);

    useEffect(() => () => {
        providerRef.current?.destroy();
        ydoc.destroy();
    }, [provider, ydoc]);

    const user = useMemo(() => ({
        name: auth.user.name,
        color: presenceColor(auth.user.id),
    }), [auth.user.id, auth.user.name]);

    const editor = useCreateBlockNote(
        withCollaboration({
            collaboration: {
                provider: { awareness: provider.awareness ?? undefined },
                fragment: ydoc.getXmlFragment('document-store'),
                user,
                showCursorLabels: 'activity',
            },
        }),
        [provider, ydoc],
    );

    useEditorChange(() => {
        if (timer.current !== null) {
            window.clearTimeout(timer.current);
        }

        timer.current = window.setTimeout(() => {
            router.patch(
                updateRoute.url({ page: page.uuid }),
                { content: editor.document },
                { preserveScroll: true, preserveState: true },
            );
        }, 1000);
    }, editor);

    useEffect(() => {
        // Remote peers via awareness (presence).
        const awareness = provider.awareness;
        if (!awareness) {
            return;
        }
        const tracked: Awareness = awareness;

        function syncPeers() {
            const localClientId = tracked.clientID;
            const states = [...tracked.getStates().entries()]
                .filter(([clientId]) => clientId !== localClientId)
                .map(([, state]) => state as { user?: { name?: string; color?: string } })
                .filter((state) => state.user !== undefined)
                .map((state) => ({
                    id: 0,
                    name: state.user?.name ?? 'Anon',
                    color: state.user?.color ?? 'oklch(0.5 0 0)',
                }));

            setPeers(states);
        }

        awareness.on('change', syncPeers);
        syncPeers();

        return () => {
            awareness.off('change', syncPeers);
        };
    }, [provider]);

    useEffect(() => {
        if (provider.awareness) {
            provider.awareness.setLocalStateField('user', user);
        }
    }, [provider, user]);

    useEffect(() => {
        setTitle(page.title);
        if (!page.title) {
            inputRef.current?.focus();
        }
    }, [page.uuid, page.title]);

    function onTitleChange(value: string) {
        setTitle(value);

        if (timer.current !== null) {
            window.clearTimeout(timer.current);
        }

        timer.current = window.setTimeout(() => {
            router.patch(updateRoute.url({ page: page.uuid }), { title: value }, {
                preserveScroll: true,
                preserveState: true,
            });
        }, 500);
    }

    function flushTitle() {
        if (timer.current !== null) {
            window.clearTimeout(timer.current);
            timer.current = null;
        }

        if (title !== page.title) {
            router.patch(updateRoute.url({ page: page.uuid }), { title }, {
                preserveScroll: true,
                preserveState: true,
            });
        }
    }

    return (
        <AppLayout tree={tree}>
            <div className="mx-auto max-w-3xl p-8">
                <div className="flex items-center gap-2">
                    <span className="text-2xl">{page.icon ?? '📄'}</span>
                    <input
                        ref={inputRef}
                        value={title}
                        onChange={(e) => onTitleChange(e.target.value)}
                        onBlur={flushTitle}
                        placeholder="Untitled"
                        className="w-full bg-transparent text-2xl font-semibold outline-none placeholder:text-ink-muted/50"
                    />
                    <div className="flex shrink-0 items-center gap-2">
                        {peers.map((peer, index) => (
                            <span
                                key={`${peer.name}-${index}`}
                                title={peer.name}
                                className="flex h-6 w-6 items-center justify-center rounded-full text-[10px] font-semibold text-white"
                                style={{ backgroundColor: peer.color }}
                            >
                                {peer.name.slice(0, 1).toUpperCase()}
                            </span>
                        ))}
                        <span
                            className={
                                'inline-block h-2 w-2 rounded-full '
                                + (status === 'connected'
                                    ? 'bg-emerald-500'
                                    : status === 'connecting'
                                        ? 'bg-amber-500'
                                        : 'bg-red-500')
                            }
                            title={status}
                        />
                    </div>
                </div>
                <div className="mt-2">
                    <BlockNoteView
                        editor={editor}
                        theme={theme}
                        editable={page.type !== 'database'}
                    />
                </div>
            </div>
        </AppLayout>
    );
}
