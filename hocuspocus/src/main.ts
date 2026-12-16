import { createServer } from "./server.ts";

const port = Number(process.env.PORT ?? 4444);

// eslint-disable-next-line no-console
createServer(port)
    .listen()
    .then(() => console.log(`hocuspocus listening on ${port}`));
