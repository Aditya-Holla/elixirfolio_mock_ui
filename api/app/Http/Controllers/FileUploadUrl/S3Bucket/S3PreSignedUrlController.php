<?php

namespace App\Http\Controllers\FileUploadUrl\S3Bucket;

use Aws\S3\S3Client;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Aws\Exception\AwsException;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\FileUploadUrl\S3Bucket\GenerateS3PreSignedUrlRequest;

class S3PreSignedUrlController extends Controller
{
    private $s3Client;
    private $bucket;

    public function __construct()
    {
        $this->s3Client = new S3Client([
            'version' => 'latest',
            'region' => config('filesystems.disks.s3.region'),
            'credentials' => [
                'key' => config('filesystems.disks.s3.key'),
                'secret' => config('filesystems.disks.s3.secret'),
            ],
        ]);

        $this->bucket = config('filesystems.disks.s3.bucket');
    }

    /**
     * Generate pre-signed URL for file upload
     */
    public function show(GenerateS3PreSignedUrlRequest $request): JsonResponse
    {
        try {
            $fileName = $request->input('file_name');
            $fileType = $request->input('file_type');
            $fileSize = $request->input('file_size');

            if (!$this->isAllowedFileType($fileType)) {
                return response()->json([
                    'success' => false,
                    'message' => 'File type not allowed'
                ], 400);
            }

            [$player_id, $s3_bucket_file_path] = $this->generateUniqueKey($fileName);

            $cmd = $this->s3Client->getCommand('PutObject', [
                'Bucket' => $this->bucket,
                'Key' => $s3_bucket_file_path,
                'ContentType' => $fileType,
                'Metadata' => [
                    'uploaded_by' => auth()->id() ?? 'anonymous',
                    'uploaded_at' => now()->toISOString(),
                ],
            ]);

            $presignedUrl = $this->s3Client->createPresignedRequest($cmd, '+2 minutes');
            return response()->json([
                'success' => true,
                'upload_url' => (string) $presignedUrl->getUri(),
                'player_id' => $player_id
            ]);
        } catch (AwsException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate upload URL: ' . $e->getMessage()
            ], 500);
        }
    }

    private function generateUniqueKey(string $fileName): array
    {
        $extension = pathinfo($fileName, PATHINFO_EXTENSION);
        $baseName = pathinfo($fileName, PATHINFO_FILENAME);
        $sanitizedName = Str::slug($baseName);

        $folder = auth()->check() ? 'user-' . auth()->id() : 'anonymous';
        $timestamp = now()->format('Y/m/d/His');
        $uuid = Str::uuid();

        return [$uuid, "uploads/custom-players/{$uuid}.{$extension}"];
    }

    private function isAllowedFileType(string $mimeType): bool
    {
        $allowedTypes = [
            'text/csv',
        ];

        return in_array($mimeType, $allowedTypes);
    }
}
