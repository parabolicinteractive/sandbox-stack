"""Render PhpMetrics' summary JSON as a compact console block (bin/score.sh)."""
import json
import sys

d = json.load(sys.stdin)
loc, cx, bugs, vio, cpl = d["LOC"], d["Complexity"], d["Bugs"], d["Violations"], d["Coupling"]
print(f"  Logical LOC: {loc['logicalLinesOfCode']}   lines/method: {loc['logicalLinesByMethod']}   comment weight: {loc['avgCommentWeight']}")
print(f"  Cyclomatic complexity/class: {cx['avgCyclomaticComplexityByClass']}   difficulty: {cx['avgDifficulty']}   rel. system complexity: {cx['avgRelativeSystemComplexity']}")
print(f"  Coupling: afferent {cpl['avgAfferentCoupling']} / efferent {cpl['avgEfferentCoupling']}   instability: {cpl['avgInstability']}")
print(f"  Predicted bugs/class: {bugs['avgBugsByClass']}   defects/class: {bugs['avgDefectsByClass']}")
print(f"  Violations: {vio['critical']} critical · {vio['error']} error · {vio['warning']} warning · {vio['information']} info")
print("  Full interactive report: server/.phpmetrics/index.html")
