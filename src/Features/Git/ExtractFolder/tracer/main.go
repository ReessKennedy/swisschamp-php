package main

import (
	"bytes"
	"encoding/base64"
	"encoding/json"
	"fmt"
	"os"
	"os/exec"
	"strings"
)

type file struct{ mode, oid string }
type change [4]interface{}

var repo string

func git(args ...string) []byte {
	c := exec.Command("git", append([]string{"-C", repo}, args...)...)
	out, err := c.Output()
	if err != nil {
		panic(fmt.Sprintf("git %s: %v %s", args[0], err, c.Stderr))
	}
	return out
}
func tree(commit string, paths []string) map[string]file {
	result := make(map[string]file)
	if len(paths) == 0 {
		return result
	}
	args := []string{"ls-tree", "-r", "-z", commit, "--"}
	for _, p := range paths {
		args = append(args, ":(literal)"+p)
	}
	for _, entry := range bytes.Split(git(args...), []byte{0}) {
		if len(entry) == 0 {
			continue
		}
		parts := bytes.SplitN(entry, []byte{'\t'}, 2)
		meta := strings.Fields(string(parts[0]))
		result[string(parts[1])] = file{meta[0], meta[2]}
	}
	return result
}
func keys(m map[string]string) []string {
	r := make([]string, 0, len(m))
	for k := range m {
		r = append(r, k)
	}
	return r
}
func main() {
	if len(os.Args) != 5 {
		fmt.Fprintln(os.Stderr, "usage: tracer repository head folder output")
		os.Exit(2)
	}
	repo = os.Args[1]
	head, folder, output := os.Args[2], os.Args[3], os.Args[4]
	tip := tree(head, []string{folder})
	selected := make(map[string]string)
	for p := range tip {
		if strings.HasPrefix(p, folder) {
			selected[p] = strings.TrimPrefix(p, folder)
		}
	}
	if len(selected) == 0 {
		panic("selected folder has no files at the branch tip")
	}
	pending := map[string]map[string]string{head: selected}
	snapshots := make(map[string]map[string]file)
	parents := make(map[string]string)
	lines := strings.Split(strings.TrimSpace(string(git("rev-list", "--topo-order", "--parents", head))), "\n")
	for i, line := range lines {
		parts := strings.Fields(line)
		commit := parts[0]
		mapping := pending[commit]
		delete(pending, commit)
		if len(parts) > 1 {
			parents[commit] = parts[1]
		}
		current := tree(commit, keys(mapping))
		snapshot := make(map[string]file)
		for path, target := range mapping {
			if f, ok := current[path]; ok {
				if prior, exists := snapshot[target]; exists && prior != f {
					panic("ambiguous file ancestry at " + commit)
				}
				snapshot[target] = f
			}
		}
		snapshots[commit] = snapshot
		for _, parent := range parts[1:] {
			tokens := bytes.Split(git("diff-tree", "-r", "--no-commit-id", "--name-status", "-z", "--no-ext-diff", "--no-textconv", "-M", "-l0", parent, commit), []byte{0})
			renames := make(map[string]string)
			added := make(map[string]bool)
			for j := 0; j < len(tokens) && len(tokens[j]) > 0; {
				status := string(tokens[j])
				j++
				path := string(tokens[j])
				j++
				if strings.HasPrefix(status, "R") {
					renames[string(tokens[j])] = path
					j++
				} else if status == "A" {
					added[path] = true
				}
			}
			if pending[parent] == nil {
				pending[parent] = make(map[string]string)
			}
			for path, target := range mapping {
				if added[path] {
					continue
				}
				old := path
				if p, ok := renames[path]; ok {
					old = p
				}
				if prior, ok := pending[parent][old]; ok && prior != target {
					panic("ambiguous shared ancestry at " + parent)
				}
				pending[parent][old] = target
			}
		}
		if i%100 == 0 {
			fmt.Fprintf(os.Stderr, "Tracing file history: %d/%d commits\n", i+1, len(lines))
		}
	}
	f, err := os.OpenFile(output, os.O_WRONLY|os.O_TRUNC, 0600)
	if err != nil {
		panic(err)
	}
	defer f.Close()
	// Encode one commit at a time so the output plan is never duplicated in memory.
	f.Write([]byte{'{'})
	for i, line := range lines {
		commit := strings.Fields(line)[0]
		before := snapshots[parents[commit]]
		now := snapshots[commit]
		changes := make([]change, 0)
		for path := range before {
			if _, ok := now[path]; !ok {
				changes = append(changes, change{"D", base64.StdEncoding.EncodeToString([]byte(path)), nil, nil})
			}
		}
		for path, item := range now {
			if before[path] != item {
				changes = append(changes, change{"M", base64.StdEncoding.EncodeToString([]byte(path)), item.mode, item.oid})
			}
		}
		if i > 0 {
			f.Write([]byte{','})
		}
		key, _ := json.Marshal(commit)
		data, err := json.Marshal(changes)
		if err != nil {
			panic(err)
		}
		f.Write(key)
		f.Write([]byte{':'})
		f.Write(data)
		delete(snapshots, commit)
	}
	f.Write([]byte{'}'})
}
