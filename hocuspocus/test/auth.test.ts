import { SignJWT } from "jose";
import { afterAll, describe, expect, it, vi } from "vitest";

import { authenticateToken } from "../src/server.js";

const secret = new TextEncoder().encode(
    process.env.WS_TOKEN_SECRET ?? "change-me-too",
);

const pageId = "42";

async function signToken(claims: Record<string, string>, expiresIn = "2m") {
    return new SignJWT(claims)
        .setProtectedHeader({ alg: "HS256" })
        .setIssuedAt()
        .setExpirationTime(expiresIn)
        .sign(secret);
}

const validClaims = {
    sub: "1",
    wid: "7",
    pid: pageId,
    jti: "unique-jti",
};

vi.stubGlobal("fetch", vi.fn(async () => new Response(null, { status: 200 })));

afterAll(() => {
    vi.unstubAllGlobals();
});

describe("authenticateToken", () => {
    it("accepts a valid member token for the matching page", async () => {
        const token = await signToken({ ...validClaims, jti: "ok-1" });
        const claims = await authenticateToken(token, `ws/7/page/${pageId}`);
        expect(claims.pid).toBe(pageId);
        expect(claims.sub).toBe("1");
    });

    it("rejects an invalid signature", async () => {
        const token = await signToken({ ...validClaims, jti: "sig-1" });
        const forged = `x${token.slice(1)}`;
        await expect(
            authenticateToken(forged, `ws/7/page/${pageId}`),
        ).rejects.toThrow();
    });

    it("rejects an expired token", async () => {
        const token = await signToken({ ...validClaims, jti: "exp-1" }, "0s");
        await new Promise((resolve) => setTimeout(resolve, 50));
        await expect(
            authenticateToken(token, `ws/7/page/${pageId}`),
        ).rejects.toThrow();
    });

    it("rejects a token for a different page", async () => {
        const token = await signToken({ ...validClaims, jti: "other-1" });
        await expect(
            authenticateToken(token, "ws/7/page/999"),
        ).rejects.toThrow("token does not cover this document");
    });

    it("rejects a non-member", async () => {
        vi.stubGlobal(
            "fetch",
            vi.fn(async () => new Response(null, { status: 403 })),
        );
        const token = await signToken({ ...validClaims, jti: "member-1" });
        await expect(
            authenticateToken(token, `ws/7/page/${pageId}`),
        ).rejects.toThrow("not a workspace member");
        vi.stubGlobal(
            "fetch",
            vi.fn(async () => new Response(null, { status: 200 })),
        );
    });

    it("rejects replayed tokens (same jti)", async () => {
        const token = await signToken({ ...validClaims, jti: "replay-1" });
        await authenticateToken(token, `ws/7/page/${pageId}`);
        await expect(
            authenticateToken(token, `ws/7/page/${pageId}`),
        ).rejects.toThrow("token replay detected");
    });
});
