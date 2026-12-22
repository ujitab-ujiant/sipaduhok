package auth

import (
	"strings"
	"testing"
	"time"
)

const testSecret = "super-secret-cbt-key-32-bytes-ok!"

func TestSignAndVerifyToken(t *testing.T) {
	now := time.Now().Truncate(time.Second)
	claims := Claims{
		Role:         "student",
		UjianID:      10,
		UjianSiswaID: 42,
		SiswaID:      7,
		NamaSiswa:    "Budi",
		ValidSoalIDs: []int64{101, 102, 103},
		DeadlineUnix: now.Add(30 * time.Minute).Unix(),
		IssuedAt:     now.Unix(),
		ExpiresAt:    now.Add(45 * time.Minute).Unix(),
	}

	tok, err := Sign(claims, testSecret)
	if err != nil {
		t.Fatalf("Sign failed: %v", err)
	}

	got, err := Verify(tok, testSecret, now)
	if err != nil {
		t.Fatalf("Verify failed: %v", err)
	}
	if got.UjianSiswaID != 42 || got.UjianID != 10 || !got.HasSoal(102) || got.HasSoal(999) {
		t.Fatalf("unexpected claims: %+v", got)
	}

	// Wrong secret rejected
	if _, err := Verify(tok, "different-secret-key-32-bytes-xx", now); err == nil {
		t.Fatalf("expected error with wrong secret")
	}

	// Tampered signature rejected
	parts := strings.Split(tok, ".")
	tampered := parts[0] + "." + parts[1][:len(parts[1])-2] + "AA"
	if _, err := Verify(tampered, testSecret, now); err == nil {
		t.Fatalf("expected error on tampered signature")
	}

	// Expired token rejected
	if _, err := Verify(tok, testSecret, now.Add(60*time.Minute)); err != ErrExpiredToken {
		t.Fatalf("expected ErrExpiredToken, got %v", err)
	}
}

func TestSignCallbackDeterministic(t *testing.T) {
	body := []byte(`{"answers":[]}`)
	sig := SignCallback(1700000000, body, testSecret)
	if !strings.HasPrefix(sig, "sha256=") || len(sig) != 7+64 {
		t.Fatalf("unexpected callback signature format: %q", sig)
	}
	if sig != SignCallback(1700000000, body, testSecret) {
		t.Fatalf("signature must be deterministic")
	}
	if sig == SignCallback(1700000001, body, testSecret) {
		t.Fatalf("signature must change with timestamp")
	}
}
