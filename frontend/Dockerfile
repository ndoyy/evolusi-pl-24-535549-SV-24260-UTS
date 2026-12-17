# ---- Tahap 1: build dengan Node.js (tidak ikut ke image akhir) ----
FROM node:22-alpine AS builder
WORKDIR /app

COPY package*.json ./
RUN npm ci

COPY . .
# Alamat API diatur lewat build-arg (tidak ditulis mati di komponen)
ARG VITE_API_URL=http://localhost:8000/api
ENV VITE_API_URL=$VITE_API_URL
RUN npm run build

# ---- Tahap 2: sajikan dengan Nginx NON-ROOT (tanpa node_modules) ----
# nginx-unprivileged berjalan sebagai user 101 dan mendengarkan di port 8080
# (port di bawah 1024 hanya boleh dibuka root, jadi bukan 80 lagi).
FROM nginxinc/nginx-unprivileged:1.28-alpine
COPY --from=builder /app/dist /usr/share/nginx/html
COPY nginx.conf /etc/nginx/conf.d/default.conf

# Jangan pernah jalan sebagai root
USER 101

# Beri tahu Docker cara memeriksa kesehatannya
HEALTHCHECK --interval=30s --timeout=5s --retries=3 \
    CMD ["wget", "-q", "--spider", "http://127.0.0.1:8080/"]

EXPOSE 8080

CMD ["nginx", "-g", "daemon off;"]