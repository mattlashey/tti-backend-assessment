<?php

namespace App\Http\Controllers\Api;

/**
 * @OA\Info(
 *     title="PRO API - Patient Reported Outcomes",
 *     version="1.0.0",
 *     description="API for submitting and retrieving Patient Reported Outcomes (PROs)"
 * )
 * @OA\SecurityScheme(
 *     securityScheme="sanctum",
 *     type="apiKey",
 *     in="header",
 *     name="Authorization",
 *     description="Use: Bearer {access_token}"
 * )
 * @OA\OpenApi(
 *     security={{"sanctum":{}}}
 * )
 * @OA\Server(
 *     url="http://localhost:8000/api",
 *     description="Local API Server"
 * )
 * @OA\Tag(
 *     name="Patients",
 *     description="Patient management"
 * )
 * @OA\Tag(
 *     name="Instruments",
 *     description="Questionnaire templates"
 * )
 * @OA\Tag(
 *     name="Submissions",
 *     description="PRO submissions"
 * )
 */
class OpenApiController
{
}
