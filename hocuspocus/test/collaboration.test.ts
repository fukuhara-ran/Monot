import { SignJWT } from "jose";
import { HocuspocusProvider } from "@hocuspocus/provider";
import * as Y from "yjs";
import { afterAll, beforeAll, describe, expect, it, vi } from "vitest";

import { createServer } from "../src/server.js";

const secret = new TextEncoder().encode(
    process.env.WS_TOKEN_SECRET ?? "change-me-too",
);

const pageId = "501";

async function signToken(jti: string) {
    return new SignJWT({
        sub: "1",
        wid: "7",
        pid: pageId,
        jti,
    })
        .setProtectedHeader({ alg: "HS256" })
        .setIssuedAt()
        .setExpirationTime("2m")
        .sign(secret);
}

function waitFor<T>(predicate: () => T | undefined, timeoutMs = 5000): Promise<T> {
    return new Promise((resolve, reject) => {
        const started = Date.now();
        const poll = () => {
            const value = predicate();
            if (value !== undefined) {
                resolve(value);
                return;
            }
            if (Date.now() - started > timeoutMs) {
                reject(new Error("timeout waiting for condition"));
                return;
            }
            setTimeout(poll, 10);
        };
        poll();
    });
}

describe("two-client collaboration", () => {
    let port: number;
    let hocuspocus: ReturnType<typeof createServer>;
    const store: Record<string, string> = {};

    beforeAll(async () => {
        port = 50000 + Math.floor(Math.random() * 10000);
        // Laravel endpoints are unreachable here; persistence is covered by the
        // Pest suite. Membership always passes, loads are empty.
        vi.stubGlobal(
            "fetch",
            vi.fn(async (url: RequestInfo | URL, init?: RequestInit) => {
                const target = String(url);
                if (target.includes("/ydoc")) {
                    const stored = store[target] ?? null;
                    return new Response(
                        JSON.stringify({ ydoc_base64: stored }),
                        { status: 200 },
                    );
                }
                if (init?.method === "POST" && target.includes("/content")) {
                    const body = JSON.parse(String(init.body)) as {
                        ydoc_base64: string;
                    };
                    store[target] = body.ydoc_base64;
                    return new Response(JSON.stringify({ stored: true }), {
                        status: 200,
                    });
                }
                return new Response(null, { status: 200 });
            }),
        );
        hocuspocus = createServer(port);
        await hocuspocus.listen(port);
    });

    afterAll(async () => {
        await hocuspocus.destroy();
        vi.unstubAllGlobals();
    });

    it("propagates client A text to client B without loss under 1s", async () => {
        const documentName = `ws/7/page/${pageId}`;
        const wsUrl = `ws://127.0.0.1:${port}`;

        const providerA = new HocuspocusProvider({
            url: wsUrl,
            name: documentName,
            token: await signToken("collab-a"),
        });
        const providerB = new HocuspocusProvider({
            url: wsUrl,
            name: documentName,
            token: await signToken("collab-b"),
        });

        const docA = providerA.document;
        const docB = providerB.document;

        await waitFor(() =>
            providerA.synced && providerB.synced ? true : undefined,
        );

        const textA = docA.getArray("content");
        const started = Date.now();
        textA.insert(0, ["hello from client A"]);

        const observed = await waitFor(() => {
            const textB = docB.getArray("content");
            const joined = textB.toArray().join("");
            return joined.includes("hello from client A")
                ? Date.now() - started
                : undefined;
        });

        expect(observed).toBeLessThan(1000);

        // Concurrent edits from both sides merge without losing either text.
        textA.push([" and A edit"]);
        docB.getArray("content").push([" plus B edit"]);
        await waitFor(() => {
            const joined = docB.getArray("content").toArray().join("");
            const other = docA.getArray("content").toArray().join("");
            return joined.includes("A edit") && joined.includes("B edit") &&
                    other.includes("A edit") && other.includes("B edit")
                ? true
                : undefined;
        });
        const finalB = docB.getArray("content").toArray().join("");
        expect(finalB).toContain("hello from client A");
        expect(finalB).toContain("A edit");
        expect(finalB).toContain("B edit");
        expect(docA.getArray("content").toArray().join("")).toBe(finalB);

        providerA.destroy();
        providerB.destroy();
    }, 15000);
});
