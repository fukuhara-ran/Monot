import * as Y from "yjs";
import { Server } from "@hocuspocus/server";
import { jwtVerify } from "jose";

const port = Number(process.env.PORT ?? 4444);
const tokenSecret = new TextEncoder().encode(
    process.env.WS_TOKEN_SECRET ?? "change-me-too",
);
const laravelUrl = process.env.LARAVEL_URL ?? "http://app";
const sharedSecret = process.env.SHARED_SECRET ?? "change-me";

interface TokenClaims {
    sub: string;
    wid: string;
    pid: string;
    jti: string;
}

const usedJti = new Set<string>();

async function checkMembership(userId: string, workspaceId: string): Promise<boolean> {
    const res = await fetch(`${laravelUrl}/internal/memberships/check`, {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            Authorization: `Bearer ${sharedSecret}`,
        },
        body: JSON.stringify({ user_id: userId, workspace_id: workspaceId }),
    });
    return res.ok;
}

export const authenticateToken = async (
    token: string,
    documentName: string,
): Promise<TokenClaims> => {
    const { payload } = await jwtVerify(token, tokenSecret);
    const claims = payload as unknown as TokenClaims;

    const pageId = documentName.split("/").pop() ?? "";
    if (pageId !== claims.pid) {
        throw new Error("token does not cover this document");
    }
    if (usedJti.has(claims.jti)) {
        throw new Error("token replay detected");
    }
    if (!(await checkMembership(claims.sub, claims.wid))) {
        throw new Error("not a workspace member");
    }

    usedJti.add(claims.jti);
    if (usedJti.size > 10_000) {
        const oldest = usedJti.values().next().value;
        if (oldest !== undefined) {
            usedJti.delete(oldest);
        }
    }

    return claims;
};

export const createServer = (listenPort: number): InstanceType<typeof Server> =>
    new Server({
        port: listenPort,

        async onAuthenticate({ token, documentName }) {
            const claims = await authenticateToken(token, documentName);
            return { user: { id: claims.sub, name: claims.sub } };
        },

        async onLoadDocument({ documentName }) {
            // Load persisted Y.Doc state from Laravel (bytea), if any.
            const pageId = documentName.split("/").pop() ?? "";
            const res = await fetch(
                `${laravelUrl}/internal/pages/${pageId}/ydoc`,
                { headers: { Authorization: `Bearer ${sharedSecret}` } },
            );
            if (!res.ok) {
                return null;
            }
            const body = (await res.json()) as { ydoc_base64: string | null };
            return body.ydoc_base64
                ? Buffer.from(body.ydoc_base64, "base64")
                : null;
        },

        debounce: 2000,

        async onStoreDocument({ documentName, document }) {
            const pageId = documentName.split("/").pop() ?? "";
            const state = Y.encodeStateAsUpdate(document);
            await fetch(`${laravelUrl}/internal/pages/${pageId}/content`, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    Authorization: `Bearer ${sharedSecret}`,
                },
                body: JSON.stringify({
                    ydoc_base64: Buffer.from(state).toString("base64"),
                }),
            });
        },
    });
