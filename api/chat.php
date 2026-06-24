<?php
/**
 * API de chat asistente virtual FinLoan
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../middleware.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Método no permitido'], 405);
}

$payload = requireAuth();
$mensaje = mb_strtolower(trim($_POST['mensaje'] ?? ''));
if (empty($mensaje)) {
    jsonResponse(['respuesta' => 'Por favor escribe tu pregunta.']);
}

// Mapa de respuestas automáticas
$respuestas = [
    'por qué no aprobaron' => 'Su solicitud fue evaluada y no cumplió con alguno de los criterios establecidos. Revise las observaciones del administrador en la sección "Mis Préstamos" o contacte a soporte para más detalles sobre los motivos específicos.',
    'por qué no aprob' => 'Su solicitud fue evaluada y no cumplió con alguno de los criterios establecidos. Revise las observaciones del administrador en la sección "Mis Préstamos" o contacte a soporte para más detalles sobre los motivos específicos.',
    'motivo del rechazo' => 'El administrador dejó observaciones en su solicitud. Ingrese a "Mis Préstamos", seleccione la solicitud y revise la sección de observaciones para conocer el motivo detallado del rechazo.',
    'apelar' => 'Si desea apelar la decisión, puede contactar a soporte al correo soporte@finloan.co indicando su número de solicitud y los argumentos para la revisión.',
    'reconsideración' => 'Puede solicitar una reconsideración enviando un correo a soporte@finloan.co con su número de solicitud y la documentación adicional que sustente su caso.',
    'solicitar' => 'Para solicitar un préstamo, ve a la sección "Solicitar" del menú, completa el formulario con tus datos personales y el monto deseado. Un administrador revisará tu solicitud en 24-72 horas hábiles.',
    'solicit' => 'Para solicitar un préstamo, ve a la sección "Solicitar" del menú, completa el formulario con tus datos personales y el monto deseado. Un administrador revisará tu solicitud en 24-72 horas hábiles.',
    'aprob' => 'La aprobación de tu préstamo depende del administrador. El tiempo estimado es de 24 a 72 horas hábiles. Recibirás una notificación cuando sea revisado.',
    'estado' => 'Puedes consultar el estado de tu solicitud en la sección "Mis Préstamos" del menú principal. Allí verás si está pendiente, en validación, aprobada o rechazada.',
    'cuánto tarda' => 'El proceso de revisión toma entre 24 y 72 horas hábiles. Una vez revisado, recibirás una notificación.',
    'requisito' => 'Los requisitos básicos son: ser mayor de 18 años, tener documento de identidad vigente y contar con ingresos mensuales comprobables. El monto mínimo es $500.000 y el máximo $50.000.000.',
    'document' => 'Necesitas: 1) Documento de identidad vigente, 2) Soportes de ingresos de los últimos 3 meses (certificado laboral, extractos bancarios o declaración de renta).',
    'modificar' => 'No es posible modificar una solicitud una vez enviada. Debes esperar a que el administrador la revise. Si necesitas cambios, contacta a soporte.',
    'rechaz' => 'Si tu préstamo fue rechazado, puedes volver a solicitarlo cuando cumplas con los requisitos. El administrador indicó el motivo en las observaciones.',
    'interés' => 'Las tasas de interés varían según el perfil del solicitante, entre 12% y 36% EA. Puedes usar nuestro simulador para calcular tu cuota aproximada.',
    'cuota' => 'Puedes calcular tu cuota mensual usando el simulador en la sección "Simulador". Ingresa el monto y el plazo para ver la proyección.',
    'pago' => 'Los pagos se realizan mensualmente según el plan de amortización. Recibirás recordatorios de cada cuota.',
    'historial' => 'No es estrictamente necesario tener historial crediticio. Cada solicitud se evalúa de forma individual por el administrador.',
    'teléfono' => 'Puedes contactarnos al +57 601 234 5678 en horario laboral de lunes a viernes de 8:00 a 18:00.',
    'correo' => 'Puedes escribirnos a soporte@finloan.co. Te responderemos en máximo 24 horas hábiles.',
    'gracias' => '¡De nada! Estamos para ayudarte. Si tienes más preguntas, aquí estaremos.',
    'hola' => '¡Hola! Soy el asistente virtual de FinLoan. ¿En qué puedo ayudarte? Puedes preguntarme sobre solicitudes, estados, requisitos, documentación o tiempos de aprobación.',
    'buenos días' => '¡Buenos días! Soy el asistente de FinLoan. ¿Cómo puedo ayudarte hoy?',
    'buenas tardes' => '¡Buenas tardes! ¿En qué puedo ayudarte con tu préstamo?',
    'ayuda' => 'Claro, estoy aquí para ayudarte. Puedes preguntarme sobre: solicitudes, estados, requisitos, documentos, plazos, tasas de interés, pagos y más.',
];

$respuesta = 'Lo siento, no entendí tu pregunta. Puedes preguntarme sobre solicitudes, estados, requisitos, documentación o tiempos de aprobación.';
foreach ($respuestas as $clave => $texto) {
    if (strpos($mensaje, $clave) !== false) {
        $respuesta = $texto;
        break;
    }
}

auditoria_registrar('Chat asistente', "Pregunta: " . $_POST['mensaje']);
jsonResponse(['respuesta' => $respuesta]);
