# MinIO không còn phát hành image chính thức (repo đã archived), nên build từ mã nguồn chính thức, ghim phiên bản.
# Chỉ dùng cho môi trường local.
FROM golang:1.24-alpine AS build

ARG MINIO_VERSION=RELEASE.2025-10-15T17-29-55Z
ARG MC_VERSION=RELEASE.2025-08-13T08-35-41Z

ENV CGO_ENABLED=0 GOTOOLCHAIN=auto

RUN go install -p 4 -trimpath -ldflags '-s -w' github.com/minio/minio@${MINIO_VERSION}
RUN go install -p 4 -trimpath -ldflags '-s -w' github.com/minio/mc@${MC_VERSION}

FROM alpine:3.22

RUN apk add --no-cache ca-certificates
COPY --from=build /go/bin/minio /go/bin/mc /usr/local/bin/
COPY --chmod=755 setup.sh /usr/local/bin/minio-setup

EXPOSE 9000 9001
VOLUME /data

CMD ["minio", "server", "/data", "--console-address", ":9001"]
