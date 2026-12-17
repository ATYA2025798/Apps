import 'package:video_compress/video_compress.dart';

/// Compresses the recorded video to 720p before upload (spec flow 4).
abstract interface class VideoCompressor {
  Future<String> compress720p(String sourcePath);
}

class NativeVideoCompressor implements VideoCompressor {
  @override
  Future<String> compress720p(String sourcePath) async {
    final info = await VideoCompress.compressVideo(
      sourcePath,
      quality: VideoQuality.Res1280x720Quality,
      deleteOrigin: false,
      includeAudio: true,
    );
    return info?.path ?? sourcePath; // if compression is unavailable, upload the original
  }
}
