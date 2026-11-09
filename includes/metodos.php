<?php
// Datos de la guía de preparación (ratio = gramos de agua por gramo de café; taza = ml por taza)
return [
    'filtro' => [
        'nombre' => 'Cafetera de filtro', 'img' => 'metodo-filtro.svg', 'alt' => 'Ilustración de una cafetera de filtro con jarra de vidrio',
        'desc' => 'Taza limpia y aromática que resalta las notas del grano. Ideal para tuestes claros y medios.',
        'tiempo' => '3 a 5 minutos', 'molienda' => 'Media', 'temp' => '92 a 96 °C', 'ratio' => 16, 'taza' => 240,
        'tips' => ['Enjuaga el filtro de papel con agua caliente antes de poner el café.', 'Vierte primero un poco de agua y espera 30 segundos para que el café “florezca”.', 'Sirve en cuanto termine para evitar que se recaliente.'],
        'cafes' => ['cafe-claro-lavado', 'pluma-hidalgo-tostado'],
    ],
    'prensa' => [
        'nombre' => 'Prensa francesa', 'img' => 'metodo-prensa.svg', 'alt' => 'Ilustración de una prensa francesa con café',
        'desc' => 'Infusión completa que da una taza con más cuerpo y textura. Funciona muy bien con tueste medio.',
        'tiempo' => '4 minutos de infusión', 'molienda' => 'Gruesa', 'temp' => '92 a 95 °C', 'ratio' => 15, 'taza' => 240,
        'tips' => ['Remueve suavemente después de verter el agua.', 'Presiona el émbolo despacio y de forma pareja.', 'No dejes el café en la prensa: sírvelo todo para que no se amargue.'],
        'cafes' => ['mezcla-huasteca', 'pluma-hidalgo-tostado'],
    ],
    'jarrito' => [
        'nombre' => 'Café en jarrito de barro', 'img' => 'metodo-jarrito.svg', 'alt' => 'Ilustración de un jarrito de barro con café de olla, canela y piloncillo',
        'desc' => 'La forma tradicional: agua con piloncillo y canela, café molido grueso y reposo antes de colar.',
        'tiempo' => '8 a 10 minutos', 'molienda' => 'Gruesa', 'temp' => 'Hervor y reposo', 'ratio' => 14, 'taza' => 250,
        'tips' => ['Disuelve el piloncillo con la canela en el agua hirviendo.', 'Apaga el fuego, agrega el café y deja reposar 5 minutos.', 'Cuela con un colador de tela o de malla fina.'],
        'cafes' => ['cafe-de-olla-huasteco', 'cafe-oscuro-de-montana'],
    ],
    'espresso' => [
        'nombre' => 'Espresso', 'img' => 'metodo-espresso.svg', 'alt' => 'Ilustración de una taza de espresso con crema',
        'desc' => 'Extracción corta a presión: intensa, con crema y la base de capuchinos y lattes.',
        'tiempo' => '25 a 30 segundos', 'molienda' => 'Muy fina', 'temp' => '90 a 94 °C', 'ratio' => 2, 'taza' => 36,
        'tips' => ['Usa unos 18 g de café para un espresso doble.', 'Compacta (tamper) de forma pareja.', 'Si sale muy rápido, muele más fino; si tarda mucho, más grueso.'],
        'cafes' => ['cafe-oscuro-de-montana', 'mezcla-huasteca'],
    ],
];
