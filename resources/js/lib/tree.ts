export type PageNode = {
    uuid: string;
    id: number;
    parent_id: number | null;
    type: string;
    title: string;
    icon: string | null;
    position: number;
    deleted_at: string | null;
};

type FlatPage = Pick<PageNode, 'uuid' | 'id' | 'parent_id' | 'title' | 'icon' | 'type' | 'position' | 'deleted_at'>;

export type TreeItem = {
    page: PageNode;
    children: TreeItem[];
    depth: number;
};

/** Builds an ordered tree from a flat list of pages (workspace-scoped). */
export function buildTree(pages: FlatPage[]): TreeItem[] {
    const byParent = new Map<number | null, FlatPage[]>();

    for (const page of pages) {
        const key = page.parent_id ?? null;
        byParent.set(key, [...(byParent.get(key) ?? []), page]);
    }

    const sort = (list: FlatPage[]) =>
        [...list].sort((a, b) => a.position - b.position || a.id - b.id);

    const walk = (parent: number | null, depth: number): TreeItem[] =>
        sort(byParent.get(parent) ?? []).map((page) => ({
            page,
            depth,
            children: walk(page.id, depth + 1),
        }));

    return walk(null, 0);
}

/** Flattens a tree in display order, skipping collapsed subtrees. */
export function flattenTree(
    items: TreeItem[],
    collapsed: Set<string>,
): TreeItem[] {
    return items.flatMap((item) =>
        collapsed.has(item.page.uuid)
            ? [item]
            : [item, ...flattenTree(item.children, collapsed)],
    );
}
