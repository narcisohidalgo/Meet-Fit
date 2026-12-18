import SwaggerUIBundle from 'swagger-ui-dist/swagger-ui-bundle.js';
import 'swagger-ui-dist/swagger-ui.css';

const contenedor = document.getElementById('swagger-ui');

SwaggerUIBundle({
    dom_id: '#swagger-ui',
    url: contenedor.dataset.openapiUrl,
    validatorUrl: null,
    persistAuthorization: false,
    queryConfigEnabled: false,
});
