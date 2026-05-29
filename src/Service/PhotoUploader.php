<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

class PhotoUploader
{
    private $photosDirectory;
    private $slugger;

    public function __construct(string $photosDirectory, SluggerInterface $slugger)
    {
        $this->photosDirectory = $photosDirectory;
        $this->slugger = $slugger;
    }

    public function upload(UploadedFile $file): string
    {
        $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = $this->slugger->slug($originalFilename);
        $fileName = $safeFilename . '-' . uniqid() . '.' . $file->guessExtension();

        try {
            $file->move($this->getPhotosDirectory(), $fileName);
        } catch (FileException $e) {
            
            throw $e;
        }

        return $fileName;
    }

    public function remove(string $filename): void
    {
        $path = $this->getPhotosDirectory() . '/' . $filename;
        if (file_exists($path)) {
            unlink($path);
        }
    }

    public function getPhotosDirectory(): string
    {
        return $this->photosDirectory;
    }
}
