import 'package:flutter/widgets.dart';

/// Match the usable viewport while preserving square boards and minimum
/// space for controls. FittedBox applies the same scale on both axes.
Size gameViewport(BoxConstraints bounds, double width, double height) {
  if (!bounds.hasBoundedWidth || !bounds.hasBoundedHeight ||
      bounds.maxWidth <= 0 || bounds.maxHeight <= 0) {
    return Size(width, height);
  }
  final ratio = bounds.maxWidth / bounds.maxHeight;
  return ratio > width / height
      ? Size(height * ratio, height)
      : Size(width, width / ratio);
}
