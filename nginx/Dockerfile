# ============================================================
# nginx/Dockerfile — Imatge de Nginx com a reverse proxy
# Versió base: nginx:1.25-alpine (lleugera i segura)
# ============================================================
# Rol dins l'arquitectura:
#   · Escolta el port 80 (i 443 en producció)
#   · Rep totes les peticions HTTP dels clients
#   · Fa proxy_pass cap al servei Apache/PHP (xarxa frontend)
#   · Serveix els fitxers estàtics directament (CSS, JS, assets)
#     sense passar per PHP → millor rendiment
# ============================================================

FROM nginx:1.25-alpine

# Eliminem la configuració per defecte de Nginx
RUN rm /etc/nginx/conf.d/default.conf

# Copiem la nostra configuració personalitzada
COPY nginx.conf /etc/nginx/conf.d/app.conf

# Els fitxers estàtics es serviran des d'aquí
# (el docker-compose munta el volum app/static aquí)
WORKDIR /var/www/html/static

# Exposem el port 80 (documentació: el docker-compose mapeja el port real)
EXPOSE 80

# Nginx s'inicia en primer pla per a Docker
CMD ["nginx", "-g", "daemon off;"]
