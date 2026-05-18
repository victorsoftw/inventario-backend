Reporte de Implementación NFC y Despliegue para Pruebas (Entrega Final)

Url del backend: https://b19f-2806-102e-d-b983-6892-143d-9c50-88d3.ngrok-free.app 

1. ¿Cómo funciona el NFC en nuestro proyecto?
El rol de la tarjeta NFC es exactamente el mismo que el del Código QR: es un puente directo entre el bien físico y su expediente en nuestro sistema web.

No hay que programar "lógica NFC" en el backend ni en el frontend.
La tarjeta NFC es solo un contenedor físico. Dentro de su chip vamos a guardar un Enlace Web (URL).
Cuando alguien acerca su celular a la tarjeta, el celular lee la URL y abre el navegador web automáticamente mostrando el bien.

2. ¿Cómo probarlo SIN COMPRAR DOMINIOS ni pagar hosting?
Para que el celular pueda abrir el sistema al escanear la tarjeta, el celular tiene que poder acceder a la página web.

A. El Backend (La Base de Datos y la API de Laravel):

Solución rápida: seguir usando Ngrok como hasta ahora (ej. la URL https://e6af-....ngrok-free.app que va que configuraron en el proxy).

Importante: La computadora que corre el backend (XAMPP/Postgres) y Ngrok debe quedarse prendida durante la demostración del lunes.


B. El Frontend (La vista del usuario en Angular/Vue):

Solución rápida: Súbirlo a Vercel o Netlify (son gratis y se conectan directo a GitHub).
hay un archivo vercel.json preparado en el código. Usar Vercel para hostear el frontend. 
Vercel dará una URL real gratis (ej. https://inventario-utc.vercel.app).
El frontend que subamos a Vercel se comunicará con el backend en Ngrok.

O al menos una URL de Ngrok exclusiva para el frontend.


















3. Tareas para implementar NFC
Grabar las tarjetas físicas para la demostración y pegarlas en los objetos físicos.

pasos a seguir:

Instalar la app NFC Tools en tu Android (el que tiene el sensor NFC).

Espera a que el equipo de Frontend suba el proyecto a Vercel (o al menos que te pasen una URL de Ngrok exclusiva para el frontend).

En tu computadora o celular, entra al sistema web y abre la vista de detalles de algún "Bien" que ya esté registrado en la base de datos (ejemplo: una Laptop Lenovo).

Copia la URL de esa página de detalles (Ejemplo: https://inventario-utc.vercel.app/bienes/detalle/040500760966666).

Abrir NFC Tools en el celular -> Selecciona la pestaña "Escribir" (Write).

Tocar en "Añadir registro" (Add a record) -> Elige "URL / URI".

Pegar la URL que copiaste y dale a "OK".

Toca el botón "Escribir / 1 Byte" (Write) y acerca tu celular a la tarjeta física hasta que diga "Escritura completa".

Prueba final: ir a la pantalla de inicio del celular, acercalo a la tarjeta y verifica que te abra automáticamente la página de la Laptop Lenovo.


4. Tareas para el resto del equipo
Para que el NFC funcione de manera elegante, el sistema necesita estar preparado para recibir al usuario que escanea.

Frontend Team:

Subir la aplicación a Vercel para tener una URL accesible desde los celulares de los maestros.
O usar ngrok

Asegurarse de que la ruta /bienes/detalle/:id (o como la hayan llamado) esté bien diseñada y se vea bien en celular (Responsive).

Ojo con el Login (Súper Importante): Si el maestro escanea la etiqueta NFC pero no tiene la sesión iniciada en su celular, el frontend debe llevarlo a la pantalla de Login, y justo después de poner su contraseña, debe redirigirlo automáticamente a la vista del bien que escaneó (para que no tenga que volver a escanearlo).


Backend Team:

El backend ya está listo. Ya genera correctamente los números de inventario y guarda la información de los bienes.

Solo deben asegurar que el servidor local de base de datos y el túnel de Ngrok estén encendidos, estables y compartidos con el Frontend el día lunes durante la evaluación.


Resumen para la Evaluación

Backend corriendo localmente expuesto al mundo con Ngrok.

Frontend subido a Vercel apuntando al Ngrok del Backend.  o ngrok al menos

Tarjetas NFC grabadas (usando NFC Tools) con las URLs de Vercel apuntando a computadoras o sillas específicas.

El evaluador acerca su celular -> El celular abre Vercel -> Vercel jala los datos de Ngrok -> Se muestra la información del inventario. ¡Proyecto Aprobado!
