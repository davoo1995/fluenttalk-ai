# FluentTalk AI

Aplicación web para **practicar inglés conversacional por voz** con un instructor de inteligencia artificial que **corrige la gramática y evalúa la pronunciación en tiempo real**.

Construida con **Laravel 13 + Azure OpenAI + Azure AI Speech**. Es la versión web de una app móvil previa en Flutter, pensada para correr incluso en hosting compartido (cPanel). Proyecto de **GOF Soluciones Tecnológicas**.

## Funcionalidades

- **Conversación por voz con un instructor de IA**: el usuario habla desde el navegador; la app transcribe, evalúa la pronunciación, genera la respuesta del instructor y la reproduce con voz sintetizada.
- **Corrección y evaluación por turno**: cada mensaje del usuario recibe corrección gramatical y evaluación, a partir de una respuesta JSON estructurada del modelo.
- **Personalización del aprendizaje**: nivel (Básico / Avanzado / Experto), estilo de respuesta (Tutor / Nativo), género y personalidad del instructor, velocidad de habla y modo de corrección.
- **Temas de conversación** precargados e **historial** de conversaciones por usuario.
- **Panel de administración**: alta y gestión de usuarios (no hay registro público) y configuración de las credenciales de Azure, **guardadas cifradas** en la base de datos.

## Decisiones técnicas destacadas

- **Capa de servicios para Azure**
  - `AzureOpenAiService` arma el *system prompt* según el perfil y el estilo del usuario, y llama a chat completions con `response_format: json_object`.
  - `AzureSpeechService` hace TTS con SSML y combina STT y *pronunciation assessment* en una sola llamada.
- **Audio procesado en el navegador**: `resources/js/conversation.js` graba el micrófono y lo codifica a WAV 16 kHz mono con la Web Audio API. Así el servidor no necesita ffmpeg ni Node y solo hace de proxy hacia Azure, lo que permite desplegar en hosting compartido.
- **Credenciales seguras**: las llaves de Azure usan el *cast* `encrypted` de Eloquent en un único registro de configuración, editable solo por administradores.
- **Manejo de errores**: las fallas de los servicios de IA (`NotConfiguredException`, `AiServiceException`) se devuelven como JSON 422 en lugar de páginas de error.
- **Autorización**: autenticación por sesión, con un middleware `admin` para las rutas de administración y Enums de PHP para roles y preferencias.

## Stack

| Área | Tecnología |
|---|---|
| Backend | PHP 8.3+ · Laravel 13 |
| Base de datos | MySQL 8 (Docker en desarrollo) |
| Frontend | Blade · Tailwind CSS v4 · Alpine.js · Vite |
| IA | Azure OpenAI (chat completions) · Azure AI Speech (TTS, STT, evaluación de pronunciación) |
| Pruebas | PHPUnit (Feature + Unit) |
| Estilo de código | Laravel Pint |

## Cómo correrla localmente

Requisitos: PHP 8.3+, Composer, Node 18+ y Docker (para MySQL).

```bash
docker compose up -d              # MySQL en 127.0.0.1:3310
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed        # crea los temas y el admin de FLUENTTALK_ADMIN_* (si no hay contraseña, genera una y la muestra)
php artisan storage:link
npm install && npm run build      # o `npm run dev` mientras desarrollas
php artisan serve --host=127.0.0.1 --port=8101
```

Abre `http://127.0.0.1:8101/login`. Para usar la conversación por voz, el administrador debe cargar las llaves de **Azure OpenAI** y **Azure AI Speech** en *Configuración*.

```bash
php artisan test                  # requiere el contenedor de MySQL corriendo
```

## Autor

**David Alejandro Orozco Orozco**, desarrollador Full Stack · GOF Soluciones Tecnológicas
[LinkedIn](https://www.linkedin.com/in/david-orozco291)
