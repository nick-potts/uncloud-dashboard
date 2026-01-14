package httpapi

import (
	"reflect"
	"strings"
	"unicode"

	"github.com/danielgtaylor/huma/v2"
)

// capitalizeFirst returns the string with the first letter capitalized.
func capitalizeFirst(s string) string {
	if s == "" {
		return s
	}
	runes := []rune(s)
	runes[0] = unicode.ToUpper(runes[0])
	return string(runes)
}

// SchemaNamer creates unique schema names by prefixing with the package name.
// This prevents collisions when different packages have types with the same name.
func SchemaNamer(t reflect.Type, hint string) string {
	name := huma.DefaultSchemaNamer(t, hint)

	// Unwrap pointer, slice, and array types to get the base type
	base := t
	for base.Kind() == reflect.Pointer || base.Kind() == reflect.Slice || base.Kind() == reflect.Array {
		base = base.Elem()
	}

	// Skip anonymous types or types without a package
	if base.Name() == "" || base.PkgPath() == "" {
		return name
	}

	// Extract package name and create prefix
	parts := strings.Split(base.PkgPath(), "/")
	pkg := parts[len(parts)-1]
	pkgPrefix := capitalizeFirst(pkg)

	// Handle list types specially to maintain "List" prefix position
	listPrefix := "List" + base.Name()
	if strings.HasPrefix(name, listPrefix) {
		return "List" + pkgPrefix + base.Name()
	}

	return pkgPrefix + name
}
