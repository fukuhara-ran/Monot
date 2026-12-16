FROM node:22-alpine

WORKDIR /srv
COPY hocuspocus/package.json hocuspocus/tsconfig.json ./
RUN npm install --omit=dev
COPY hocuspocus/src ./src
CMD ["node", "--experimental-strip-types", "src/main.ts"]
