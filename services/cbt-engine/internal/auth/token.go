package auth

import (
	"crypto/hmac"
	"crypto/sha256"
	"encoding/base64"
	"encoding/hex"
	"encoding/json"
	"errors"
	"fmt"
	"strconv"
	"strings"
	"time"
)

var (
	ErrMalformedToken = errors.New("malformed token")
	ErrInvalidSig     = errors.New("invalid token signature")
	ErrExpiredToken   = errors.New("token expired")
	ErrWeakSecret     = errors.New("secret must be at least 16 characters")
)

type Claims struct {
	Role         string  `json:"role"`
	UjianID      int64   `json:"ujian_id"`
	UjianSiswaID int64   `json:"ujian_siswa_id,omitempty"`
	SiswaID      int64   `json:"siswa_id,omitempty"`
	GuruID       int64   `json:"guru_id,omitempty"`
	NamaSiswa    string  `json:"nama_siswa,omitempty"`
	ValidSoalIDs []int64 `json:"valid_soal_ids,omitempty"`
	DeadlineUnix int64   `json:"deadline_unix,omitempty"`
	IssuedAt     int64   `json:"iat"`
	ExpiresAt    int64   `json:"exp"`
}

func (c *Claims) HasSoal(soalID int64) bool {
	for _, id := range c.ValidSoalIDs {
		if id == soalID {
			return true
		}
	}
	return false
}

func (c *Claims) IsExpired(now time.Time) bool {
	return c.ExpiresAt <= 0 || now.Unix() > c.ExpiresAt
}

func (c *Claims) IsPastDeadline(now time.Time) bool {
	return c.DeadlineUnix > 0 && now.Unix() > c.DeadlineUnix
}

func Sign(claims Claims, secret string) (string, error) {
	if len(secret) < 16 {
		return "", ErrWeakSecret
	}
	raw, err := json.Marshal(claims)
	if err != nil {
		return "", err
	}
	payload := base64.RawURLEncoding.EncodeToString(raw)
	mac := hmac.New(sha256.New, []byte(secret))
	mac.Write([]byte(payload))
	sig := base64.RawURLEncoding.EncodeToString(mac.Sum(nil))
	return payload + "." + sig, nil
}

func Verify(token, secret string, now time.Time) (*Claims, error) {
	if len(secret) < 16 {
		return nil, ErrWeakSecret
	}
	parts := strings.Split(token, ".")
	if len(parts) != 2 || parts[0] == "" || parts[1] == "" {
		return nil, ErrMalformedToken
	}

	mac := hmac.New(sha256.New, []byte(secret))
	mac.Write([]byte(parts[0]))
	expectedSig := mac.Sum(nil)

	providedSig, err := base64.RawURLEncoding.DecodeString(parts[1])
	if err != nil || !hmac.Equal(expectedSig, providedSig) {
		return nil, ErrInvalidSig
	}

	rawPayload, err := base64.RawURLEncoding.DecodeString(parts[0])
	if err != nil {
		return nil, ErrMalformedToken
	}

	var claims Claims
	if err := json.Unmarshal(rawPayload, &claims); err != nil {
		return nil, fmt.Errorf("%w: %v", ErrMalformedToken, err)
	}
	if claims.IsExpired(now) {
		return nil, ErrExpiredToken
	}
	return &claims, nil
}

func SignCallback(timestamp int64, body []byte, secret string) string {
	mac := hmac.New(sha256.New, []byte(secret))
	mac.Write([]byte(strconv.FormatInt(timestamp, 10)))
	mac.Write([]byte("."))
	mac.Write(body)
	return "sha256=" + hex.EncodeToString(mac.Sum(nil))
}
