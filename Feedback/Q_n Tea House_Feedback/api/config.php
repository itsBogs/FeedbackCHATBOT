<?php
// Configuration for server-side Gemini proxy.
// IMPORTANT: Set your GEMINI API key here or export as environment variable 'GEMINI_API_KEY'.
return [
    'GEMINI_API_KEY' => getenv('GEMINI_API_KEY') ?: 'AIzaSyAFeHIHyIHHSbWqTc7oz-CIglTjARnC9tw',
    // Recommended model to use. Change if needed.
    'MODEL' => 'gemini-1.5',
    // Optional: timeout in seconds for external requests
    'TIMEOUT' => 10,
];
