package qrcode

import (
	"bytes"
	"math"
	"strings"

	"github.com/yeqown/go-qrcode/writer/standard"
)

// NopWriteCloser wraps a bytes.Buffer to satisfy io.WriteCloser
// This struct was missing in the previous build, causing the undefined error.
type NopWriteCloser struct {
	*bytes.Buffer
}

// --- Shape Implementation ---

type HybridShape struct {
	FinderShape string
	DataShape   string
	
	// Context for calculating positions
	MatrixWidth int
	BlockWidth  int
	Border      int
}

// DrawFinder handles the 3 large corner markers
func (s *HybridShape) DrawFinder(ctx *standard.DrawContext) {
	ctx.Context.SetColor(ctx.Color())
	
	shapeName := strings.ToLower(s.FinderShape)

	if shapeName == "goutte" || shapeName == "droplet" {
		s.drawBigDropletFinder(ctx)
		return
	}
	if shapeName == "circle" {
		s.drawBigCircleFinder(ctx)
		return
	}
	if shapeName == "square" {
		s.drawBigSquareFinder(ctx)
		return
	}
	s.drawShape(ctx, s.FinderShape)
}

// Draw handles data modules
func (s *HybridShape) Draw(ctx *standard.DrawContext) {
	ctx.Context.SetColor(ctx.Color())
	s.drawShape(ctx, s.DataShape)
}

func (s *HybridShape) drawShape(ctx *standard.DrawContext, shape string) {
	switch strings.ToLower(shape) {
	case "circle":
		s.drawCircle(ctx)
	case "star":
		s.drawStar(ctx)
	case "square":
		fallthrough
	default:
		s.drawSquare(ctx)
	}
}

// --- Drawing Primitives (Small Modules) ---

func (s *HybridShape) drawSquare(ctx *standard.DrawContext) {
	x, y := ctx.UpperLeft()
	w, h := ctx.Edge()
	ctx.Context.DrawRectangle(float64(x), float64(y), float64(w), float64(h))
	ctx.Context.Fill()
}

func (s *HybridShape) drawCircle(ctx *standard.DrawContext) {
	x, y := ctx.UpperLeft()
	w, h := ctx.Edge()
	
	cx := float64(x) + float64(w)/2.0
	cy := float64(y) + float64(h)/2.0
	radius := float64(w) / 2.0

	ctx.Context.DrawCircle(cx, cy, radius)
	ctx.Context.Fill()
}

func (s *HybridShape) drawStar(ctx *standard.DrawContext) {
	x, y := ctx.UpperLeft()
	w, h := ctx.Edge()
	
	cx := float64(x) + float64(w)/2.0
	cy := float64(y) + float64(h)/2.0
	
	outerRadius := float64(w) / 2.0
	innerRadius := outerRadius * 0.4
	points := 5

	for i := 0; i < points*2; i++ {
		angle := (float64(i) * math.Pi) / float64(points) - (math.Pi / 2)
		r := innerRadius
		if i%2 == 0 {
			r = outerRadius
		}
		px := cx + math.Cos(angle)*r
		py := cy + math.Sin(angle)*r
		if i == 0 {
			ctx.Context.MoveTo(px, py)
		} else {
			ctx.Context.LineTo(px, py)
		}
	}
	ctx.Context.ClosePath()
	ctx.Context.Fill()
}

// --- Big Shape Logic ---

func (s *HybridShape) isFinderCenter(ctx *standard.DrawContext) bool {
	xPixel, yPixel := ctx.UpperLeft()
	
	col := int(math.Round((float64(xPixel) - float64(s.Border)) / float64(s.BlockWidth)))
	row := int(math.Round((float64(yPixel) - float64(s.Border)) / float64(s.BlockWidth)))

	isTL := (col == 3 && row == 3)
	isTR := (col == s.MatrixWidth-4 && row == 3)
	isBL := (col == 3 && row == s.MatrixWidth-4)

	return isTL || isTR || isBL
}

func (s *HybridShape) drawBigCircleFinder(ctx *standard.DrawContext) {
	if !s.isFinderCenter(ctx) {
		return
	}

	xPixel, yPixel := ctx.UpperLeft()
	cx := float64(xPixel) + float64(s.BlockWidth)/2.0
	cy := float64(yPixel) + float64(s.BlockWidth)/2.0

	outerRadius := float64(s.BlockWidth) * 3.5
	innerRadius := float64(s.BlockWidth) * 2.5
	centerRadius := float64(s.BlockWidth) * 1.5

	// A. Outer Circle (Use Current Color = FG)
	ctx.Context.DrawCircle(cx, cy, outerRadius)
	ctx.Context.Fill()

	// B. Inner Gap (Use Background Color if possible, defaulting to White)
	ctx.Context.SetRGB(1, 1, 1) 
	ctx.Context.DrawCircle(cx, cy, innerRadius)
	ctx.Context.Fill()

	// C. Center Dot (Restore FG)
	ctx.Context.SetColor(ctx.Color()) 
	ctx.Context.DrawCircle(cx, cy, centerRadius)
	ctx.Context.Fill()
}

func (s *HybridShape) drawBigSquareFinder(ctx *standard.DrawContext) {
	if !s.isFinderCenter(ctx) {
		return
	}

	xPixel, yPixel := ctx.UpperLeft()
	cx := float64(xPixel) + float64(s.BlockWidth)/2.0
	cy := float64(yPixel) + float64(s.BlockWidth)/2.0

	outerRadius := float64(s.BlockWidth) * 3.5
	innerRadius := float64(s.BlockWidth) * 2.5
	centerRadius := float64(s.BlockWidth) * 1.5

	ctx.Context.DrawRectangle(cx-outerRadius, cy-outerRadius, outerRadius*2, outerRadius*2)
	ctx.Context.Fill()

	ctx.Context.SetRGB(1, 1, 1) // White Gap
	ctx.Context.DrawRectangle(cx-innerRadius, cy-innerRadius, innerRadius*2, innerRadius*2)
	ctx.Context.Fill()

	ctx.Context.SetColor(ctx.Color()) // Restore FG
	ctx.Context.DrawRectangle(cx-centerRadius, cy-centerRadius, centerRadius*2, centerRadius*2)
	ctx.Context.Fill()
}

func (s *HybridShape) drawBigDropletFinder(ctx *standard.DrawContext) {
	if !s.isFinderCenter(ctx) {
		return
	}

	xPixel, yPixel := ctx.UpperLeft()
	
	col := int(math.Round((float64(xPixel) - float64(s.Border)) / float64(s.BlockWidth)))
	row := int(math.Round((float64(yPixel) - float64(s.Border)) / float64(s.BlockWidth)))
	
	isTL := (col == 3 && row == 3)
	isTR := (col == s.MatrixWidth-4 && row == 3)
	isBL := (col == 3 && row == s.MatrixWidth-4)

	cx := float64(xPixel) + float64(s.BlockWidth)/2.0
	cy := float64(yPixel) + float64(s.BlockWidth)/2.0
	
	outerRadius := float64(s.BlockWidth) * 3.5
	innerRadius := float64(s.BlockWidth) * 2.5
	centerRadius := float64(s.BlockWidth) * 1.5

	corner := ""
	if isTL { corner = "TL" }
	if isTR { corner = "TR" }
	if isBL { corner = "BL" }

	s.drawTeardropPath(ctx, cx, cy, outerRadius, corner)
	ctx.Context.Fill()

	ctx.Context.SetRGB(1, 1, 1) // White Gap
	s.drawTeardropPath(ctx, cx, cy, innerRadius, corner)
	ctx.Context.Fill()

	ctx.Context.SetColor(ctx.Color())
	ctx.Context.DrawCircle(cx, cy, centerRadius)
	ctx.Context.Fill()
}

func (s *HybridShape) drawTeardropPath(ctx *standard.DrawContext, cx, cy, r float64, sharpCorner string) {
	ctx.Context.NewSubPath()
	ctx.Context.MoveTo(cx, cy - r)

	if sharpCorner == "TR" {
		ctx.Context.LineTo(cx + r, cy - r)
		ctx.Context.LineTo(cx + r, cy)
	} else {
		ctx.Context.DrawArc(cx, cy, r, -math.Pi/2, 0)
	}

	if sharpCorner == "BR" {
		ctx.Context.LineTo(cx + r, cy + r)
		ctx.Context.LineTo(cx, cy + r)
	} else {
		ctx.Context.DrawArc(cx, cy, r, 0, math.Pi/2)
	}

	if sharpCorner == "BL" {
		ctx.Context.LineTo(cx - r, cy + r)
		ctx.Context.LineTo(cx - r, cy)
	} else {
		ctx.Context.DrawArc(cx, cy, r, math.Pi/2, math.Pi)
	}

	if sharpCorner == "TL" {
		ctx.Context.LineTo(cx - r, cy - r)
		ctx.Context.LineTo(cx, cy - r)
	} else {
		ctx.Context.DrawArc(cx, cy, r, math.Pi, 3*math.Pi/2)
	}

	ctx.Context.ClosePath()
}
