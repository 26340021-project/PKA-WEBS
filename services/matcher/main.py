import re
from typing import Annotated

from fastapi import FastAPI
from pydantic import BaseModel, Field

app = FastAPI(
    title="PKA Career Matcher",
    description="Explainable keyword matching for candidate skills and job requirements.",
    version="1.0.0",
)

Skill = Annotated[str, Field(min_length=1, max_length=120)]


class MatchRequest(BaseModel):
    candidate_skills: list[Skill] = Field(default_factory=list, max_length=50)
    required_skills: list[Skill] = Field(min_length=1, max_length=50)


class MatchResult(BaseModel):
    match_percent: int
    matched_skills: list[str]
    missing_skills: list[str]
    required_count: int
    method: str = "normalized_skill_overlap"


def normalize(value: str) -> str:
    return re.sub(r"\s+", " ", value.strip().casefold())


@app.get("/health")
def health() -> dict[str, str]:
    return {"status": "ok"}


@app.post("/match", response_model=MatchResult)
def match_skills(request: MatchRequest) -> MatchResult:
    candidate_by_key = {
        normalize(skill): skill.strip()
        for skill in request.candidate_skills
        if normalize(skill)
    }
    required_by_key = {
        normalize(skill): skill.strip()
        for skill in request.required_skills
        if normalize(skill)
    }
    matched_keys = [key for key in required_by_key if key in candidate_by_key]
    missing_keys = [key for key in required_by_key if key not in candidate_by_key]
    required_count = len(required_by_key)
    percentage = round(len(matched_keys) / required_count * 100) if required_count else 0

    return MatchResult(
        match_percent=percentage,
        matched_skills=[required_by_key[key] for key in matched_keys],
        missing_skills=[required_by_key[key] for key in missing_keys],
        required_count=required_count,
    )
