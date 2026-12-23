#!/bin/sh
# Tạo bucket và mở quyền đọc công khai cho prefix public/. Chạy lại nhiều lần không sao.
set -eu

mc alias set local "$MINIO_ENDPOINT" "$MINIO_ROOT_USER" "$MINIO_ROOT_PASSWORD" >/dev/null
mc mb --ignore-existing "local/$MINIO_BUCKET"

# Chỉ cho đọc từng file khi biết đường dẫn, không cho liệt kê bucket
cat > /tmp/policy.json <<JSON
{
    "Version": "2012-10-17",
    "Statement": [{
        "Effect": "Allow",
        "Principal": {"AWS": ["*"]},
        "Action": ["s3:GetObject"],
        "Resource": ["arn:aws:s3:::$MINIO_BUCKET/public/*"]
    }]
}
JSON
mc anonymous set-json /tmp/policy.json "local/$MINIO_BUCKET"
