#production environment
FROM nginx:stable-alpine
LABEL maintainer="coker23333@gmail.com"
LABEL version="1.0.0"

COPY ./ /usr/share/nginx/html
EXPOSE 80
CMD ["nginx", "-g", "daemon off;"]