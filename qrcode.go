package qrcode

// #include "qrcode.h"
// #include <stdlib.h>
// #include <Zend/zend_types.h>
import "C"
import (
	"bytes"
	"unsafe"

	"github.com/dunglas/frankenphp"
	"image"
	"image/color"
	"image/draw"
	_ "image/jpeg"
	_ "image/png"
	"os"
	"strconv"
	"strings"
	"github.com/yeqown/go-qrcode/v2"
	"github.com/yeqown/go-qrcode/writer/standard"
	xdraw "golang.org/x/image/draw"
)

func init() {
	frankenphp.RegisterExtension(unsafe.Pointer(&C.qrcode_module_entry))
}

func (wc *NopWriteCloser) Close() error {
	return nil
}

func parseColor(s string) color.Color {
	s = strings.TrimPrefix(s, "#")
	
	if strings.ToLower(s) == "transparent" {
		return color.Transparent
	}

	var r, g, b, a uint8 = 0, 0, 0, 255

	switch len(s) {
	case 3: // "F00"
		v, _ := strconv.ParseUint(s, 16, 16)
		r = uint8((v>>8)&0xF) * 17
		g = uint8((v>>4)&0xF) * 17
		b = uint8(v&0xF) * 17
	case 6: // "FF0000"
		v, _ := strconv.ParseUint(s, 16, 32)
		r = uint8(v >> 16)
		g = uint8((v >> 8) & 0xFF)
		b = uint8(v & 0xFF)
	case 8: // "FF000080" (Alpha)
		v, _ := strconv.ParseUint(s, 16, 32)
		r = uint8(v >> 24)
		g = uint8((v >> 16) & 0xFF)
		b = uint8((v >> 8) & 0xFF)
		a = uint8(v & 0xFF)
	}

	return color.RGBA{R: r, G: g, B: b, A: a}
}

func generateQR(text, finderShape, dataShape, logoPath, fgColor, bgColor string) ([]byte, error) {
	qrc, err := qrcode.New(text)
	if err != nil {
		return nil, err
	}

	// 1. Dimensions
	matrixDim := qrc.Dimension()
	
	// Prepare buffer and writer
	buf := new(bytes.Buffer)
	bufWriter := &NopWriteCloser{Buffer: buf}
	
	// Initialize Standard Writer with buffer
	// FIX: NewWithWriter returns only 1 value (the writer), no error.
	tmpW := standard.NewWithWriter(bufWriter) 
	attr := tmpW.Attribute(matrixDim)

	var opts []standard.ImageOption

	// 2. Colors
	opts = append(opts, standard.WithFgColor(parseColor(fgColor)))
	opts = append(opts, standard.WithBgColor(parseColor(bgColor)))

	// 3. Logo Logic
	if logoPath != "" {
		file, err := os.Open(logoPath)
		if err != nil { return nil, err }
		defer file.Close()

		srcLogo, _, err := image.Decode(file)
		if err != nil { return nil, err }

		maxLogoW := int(float64(attr.W) * 0.3)
		maxLogoH := int(float64(attr.H) * 0.3)
		
		finalLogo := srcLogo
		srcBounds := srcLogo.Bounds()
		if srcBounds.Dx() > maxLogoW || srcBounds.Dy() > maxLogoH {
			ratioW := float64(maxLogoW) / float64(srcBounds.Dx())
			ratioH := float64(maxLogoH) / float64(srcBounds.Dy())
			ratio := ratioW
			if ratioH < ratio { ratio = ratioH }
			targetW := int(float64(srcBounds.Dx()) * ratio)
			targetH := int(float64(srcBounds.Dy()) * ratio)
			
			dst := image.NewRGBA(image.Rect(0, 0, targetW, targetH))
			xdraw.CatmullRom.Scale(dst, dst.Bounds(), srcLogo, srcBounds, draw.Over, nil)
			finalLogo = dst
		}

		opts = append(opts, standard.WithLogoImage(finalLogo))
		opts = append(opts, standard.WithLogoSizeMultiplier(2))
	}

	// 4. Custom Shape
	shape := &HybridShape{
		FinderShape: finderShape,
		DataShape:   dataShape,
		MatrixWidth: matrixDim,
		BlockWidth:  attr.BlockWidth,
		Border:      attr.Borders[0],
	}
	opts = append(opts, standard.WithCustomShape(shape))

	// 5. Save to Buffer
	// FIX: NewWithWriter returns only 1 value here as well.
	w := standard.NewWithWriter(bufWriter, opts...)
	
	// Note: We don't check `err` here because NewWithWriter doesn't return one.

	if err = qrc.Save(w); err != nil {
		return nil, err
	}

	return buf.Bytes(), nil
}

//export gen_qrcode
//export_php:function gen_qrcode(string $text, array $options = []): ?string
func gen_qrcode(text *C.zend_string, options *C.zval) unsafe.Pointer {
	goText := frankenphp.GoString(unsafe.Pointer(text))

	// Default Options
	finderShape := "square"
	dataShape   := "square"
	logoPath    := ""
	fgColor     := "#000000"
	bgColor     := "#FFFFFF"

	// Parse Options Array
	if options != nil {
		optsMap, err := frankenphp.GoMap[any](unsafe.Pointer(options))
		
		if err == nil {
			if v, ok := optsMap["finder"].(string); ok { finderShape = v }
			if v, ok := optsMap["data"].(string); ok   { dataShape = v }
			if v, ok := optsMap["logo"].(string); ok   { logoPath = v }
			if v, ok := optsMap["fg"].(string); ok     { fgColor = v }
			if v, ok := optsMap["bg"].(string); ok     { bgColor = v }
		}
	}

	bytes, err := generateQR(goText, finderShape, dataShape, logoPath, fgColor, bgColor)
	if err != nil {
		return nil
	}

	// Returns unsafe.Pointer directly without casting to *C.zend_string
	return frankenphp.PHPString(string(bytes), false)
}
