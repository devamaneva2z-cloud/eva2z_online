<?php

namespace App\Http\Controllers;

use App\Models\VaultDocument;
use App\Services\VaultStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VaultController extends Controller
{
    /**
     * List documents
     */
    public function index()
    {
        return VaultDocument::where('user_id', auth()->id())
            ->where('status', 'active')
            ->select('id', 'file_name', 'file_type', 'created_at')
            ->get();
    }

    /**
     * Upload encrypted document (NORMAL UPLOAD STYLE)
     */
    public function upload(Request $request, VaultStorageService $storage)
    {
        $validator = Validator::make($request->all(), [
            'file_name'      => 'required|string|max:255',
            'file_type'      => 'required|string|max:100',
            'encrypted_file' => 'required|file|max:10240', // 10MB
            'salt'           => 'required|string',
            'iv'             => 'required|string',
            'auth_tag'       => 'required|string',
            'checksum'       => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        // ?? Store encrypted file
        $path = $storage->store(auth()->id(), $request->file('encrypted_file'));

        // ?? Save metadata
        $doc = VaultDocument::create([
            'user_id'      => auth()->id(),
            'file_name'    => $data['file_name'],
            'file_type'    => $data['file_type'],
            'storage_path' => $path,
            'salt'         => $data['salt'],
            'iv'           => $data['iv'],
            'auth_tag'     => $data['auth_tag'],
            'checksum'     => $data['checksum'],
            'size'         => $request->file('encrypted_file')->getSize(),
        ]);

        return response()->json([
            'success' => true,
            'id'      => $doc->id,
        ], 201);
    }



    public function updateDocumentById($id, Request $request, VaultStorageService $storage)
    {
        $validator = Validator::make($request->all(), [
            'file_name'      => 'required|string|max:255',
            'file_type'      => 'required|string|max:100',
            'encrypted_file' => 'nullable|file|max:10240', // optional
            'salt'           => 'required|string',
            'iv'             => 'required|string',
            'auth_tag'       => 'required|string',
            'checksum'       => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors(),
            ], 422);
        }

        $data   = $validator->validated();
        $userId = auth()->id();

        // ? Find document by ID
        $doc = VaultDocument::where('id', $id)
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->first();

        if (!$doc) {
            return response()->json([
                'success' => false,
                'message' => 'Document not found or not allowed'
            ], 404);
        }

        // ? If new file uploaded -> store & replace
        if ($request->hasFile('encrypted_file')) {
            $path = $storage->store($userId, $request->file('encrypted_file'));

            $doc->storage_path = $path;
            $doc->size = $request->file('encrypted_file')->getSize();
        }

        // ? Update metadata
        $doc->file_name   = $data['file_name'];
        $doc->file_type   = $data['file_type'];
        $doc->salt        = $data['salt'];
        $doc->iv          = $data['iv'];
        $doc->auth_tag    = $data['auth_tag'];
        $doc->checksum    = $data['checksum'];

        $doc->save();

        return response()->json([
            'success' => true,
            'message' => 'Document updated successfully',
            'id'      => $doc->id,
            'doc_key' => $doc->doc_key,
        ]);
    }

    /**
     * Download encrypted file (SECURE STREAM)
     */


    public function download($id, VaultStorageService $storage)
    {
        $doc = VaultDocument::where('id', $id)
            ->where('user_id', auth()->id())
            ->where('status', 'active')
            ->firstOrFail();

        $absolutePath = $storage->getAbsolutePath($doc->storage_path);

        if (!file_exists($absolutePath)) {
            abort(404, 'File not found');
        }

        return response()->streamDownload(function () use ($absolutePath) {
            $handle = fopen($absolutePath, 'rb');
            while (!feof($handle)) {
                echo fread($handle, 8192);
                flush();
            }
            fclose($handle);
        }, $doc->file_name . '.enc', [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => 'attachment',
        ]);
    }


    /**
     * Soft delete document
     */
    public function delete($id)
    {
        $doc = VaultDocument::where('id', $id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $doc->update(['status' => 'deleted']);

        return response()->json(['success' => true]);
    }
}
